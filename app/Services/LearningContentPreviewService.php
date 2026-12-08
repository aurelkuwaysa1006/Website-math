<?php

namespace App\Services;

use App\Models\LearningContent;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Process\Exception\ProcessFailedException;

class LearningContentPreviewService
{
    public function response(LearningContent $content): StreamedResponse
    {
        abort_unless($content->supportsPreview(), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($content->file_path), 404);

        $previewName = $this->previewFileName($content);
        $headers = [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($content->mime_type === 'application/pdf') {
            return $disk->response($content->file_path, $previewName, $headers, 'inline');
        }

        $cachePath = $this->cachePath($content);

        if (! $disk->exists($cachePath)) {
            $this->convertToPdf($content, $cachePath);
        }

        return $disk->response($cachePath, $previewName, $headers, 'inline');
    }

    public function forget(int $learningContentId): void
    {
        $disk = Storage::disk('local');
        $cacheDirectory = 'document-previews/'.$learningContentId;

        if ($disk->directoryExists($cacheDirectory) && ! $disk->deleteDirectory($cacheDirectory)) {
            throw new RuntimeException('Pratinjau lama tidak dapat dihapus.');
        }
    }

    private function convertToPdf(LearningContent $content, string $cachePath): void
    {
        $disk = Storage::disk('local');
        $workDirectory = storage_path('app/private/document-preview-work/'.Str::uuid());
        $extension = strtolower(pathinfo($content->original_file_name, PATHINFO_EXTENSION));
        $inputPath = $workDirectory.DIRECTORY_SEPARATOR.'source.'.$extension;
        $outputPath = $workDirectory.DIRECTORY_SEPARATOR.'source.pdf';

        if (! mkdir($workDirectory, 0700, true) && ! is_dir($workDirectory)) {
            throw new RuntimeException('Folder sementara pratinjau tidak dapat dibuat.');
        }

        try {
            if (! copy($disk->path($content->file_path), $inputPath)) {
                throw new RuntimeException('Berkas sumber tidak dapat disalin untuk pratinjau.');
            }

            // Profil tetap: inisialisasi LibreOffice hanya sekali, konversi berikutnya lebih cepat dan stabil.
            $sharedProfile = storage_path('app/private/document-preview-profile');

            if (! is_dir($sharedProfile)) {
                mkdir($sharedProfile, 0700, true);
            }

            $attempt = $this->runConverter($content, $workDirectory, $inputPath, $sharedProfile);
            $converted = $attempt['ok'] && $this->waitForPdf($outputPath, 12);

            if (! $converted && ! $attempt['timedOut']) {
                // Profil bersama bisa terkunci oleh konversi lain — coba sekali lagi dengan profil segar.
                $attempt = $this->runConverter($content, $workDirectory, $inputPath, $workDirectory.DIRECTORY_SEPARATOR.'profile');
                $converted = $attempt['ok'] && $this->waitForPdf($outputPath, 15);
            }

            $outputSize = is_file($outputPath) ? filesize($outputPath) : false;

            if (! $converted || ! is_int($outputSize) || $outputSize === 0) {
                $this->abortConversion($content, 'Konverter tidak menghasilkan PDF. [TEMP='.var_export(getenv('TEMP'), true).' | TMP='.var_export(getenv('TMP'), true).' | SYSTEMROOT='.var_export(getenv('SYSTEMROOT'), true).' | WINDIR='.var_export(getenv('WINDIR'), true).' | COMSPEC='.var_export(getenv('COMSPEC'), true).' | PATHlen='.strlen((string) getenv('PATH')).' | USERPROFILE='.var_export(getenv('USERPROFILE'), true).' | LOCALAPPDATA='.var_export(getenv('LOCALAPPDATA'), true).' | sapi='.PHP_SAPI.']');
            }

            $stream = fopen($outputPath, 'rb');

            if (! is_resource($stream)) {
                throw new RuntimeException('PDF hasil konversi tidak dapat dibaca.');
            }

            try {
                if (! $disk->put($cachePath, $stream)) {
                    throw new RuntimeException('PDF hasil konversi tidak dapat disimpan.');
                }
            } finally {
                fclose($stream);
            }
        } finally {
            if (File::isDirectory($workDirectory) && ! File::deleteDirectory($workDirectory)) {
                Log::warning('Folder kerja pratinjau dokumen tidak dapat dibersihkan.', [
                    'learning_content_id' => $content->getKey(),
                    'path' => $workDirectory,
                ]);
            }
        }
    }

    /**
     * @return array<string, string>
     */
    private function converterEnvironment(): array
    {
        return array_filter([
            'PATH' => (string) (getenv('PATH') ?: 'C:\\Windows\\System32;C:\\Windows'),
            'SYSTEMROOT' => (string) (getenv('SYSTEMROOT') ?: 'C:\\WINDOWS'),
            'WINDIR' => 'C:\\WINDOWS',
            'COMSPEC' => 'C:\\WINDOWS\\system32\\cmd.exe',
            'TEMP' => (string) (getenv('TEMP') ?: sys_get_temp_dir()),
            'TMP' => (string) (getenv('TMP') ?: sys_get_temp_dir()),
        ]);
    }

    /**
     * @return array{ok: bool, timedOut: bool}
     */
    private function runConverter(
        LearningContent $content,
        string $workDirectory,
        string $inputPath,
        string $profilePath,
    ): array {
        try {
            $pending = Process::timeout(90)->path($workDirectory);

            // Symfony Process membangun env-block proses anak dari $_SERVER/$_ENV.
            // Setelah bootstrap Laravel (dotenv), env-block hasilnya membuat penulisan
            // output LibreOffice gagal (Io Write) — kirim whitelist env yang bersih.
            if (PHP_OS_FAMILY === 'Windows') {
                $pending = $pending->env($this->converterEnvironment());
            }

            $result = $pending->run([
                config('services.document_preview.binary'),
                '-env:UserInstallation='.$this->fileUrl($profilePath),
                '--headless',
                '--convert-to',
                'pdf',
                '--outdir',
                $workDirectory,
                $inputPath,
            ]);
        } catch (ProcessTimedOutException) {
            return ['ok' => false, 'timedOut' => true];
        } catch (ProcessFailedException $exception) {
            Log::warning('Proses konversi pratinjau gagal dijalankan.', [
                'learning_content_id' => $content->getKey(),
                'profile' => $profilePath,
                'reason' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'timedOut' => false];
        }

        if ($result->failed()) {
            Log::warning('Konverter pratinjau keluar dengan status gagal.', [
                'learning_content_id' => $content->getKey(),
                'profile' => $profilePath,
                'exit_code' => $result->exitCode(),
                'reason' => $result->errorOutput() ?: $result->output(),
            ]);

            return ['ok' => false, 'timedOut' => false];
        }

        return ['ok' => true, 'timedOut' => false];
    }

    private function waitForPdf(string $outputPath, int $seconds): bool
    {
        $deadline = microtime(true) + $seconds;

        do {
            clearstatcache(true, $outputPath);

            if (is_file($outputPath) && filesize($outputPath) > 0) {
                return true;
            }

            usleep(500_000);
        } while (microtime(true) < $deadline);

        return false;
    }

    private function abortConversion(
        LearningContent $content,
        string $reason,
        ?\Throwable $exception = null,
    ): never {
        Log::error('Pratinjau dokumen Office gagal dikonversi.', [
            'learning_content_id' => $content->getKey(),
            'reason' => $reason,
            'exception' => $exception,
        ]);

        abort(503, 'Pratinjau berkas belum tersedia. Silakan unduh berkasnya.');
    }

    private function cachePath(LearningContent $content): string
    {
        $version = hash('sha256', implode('|', [
            $content->file_path,
            $content->file_size,
            $content->mime_type,
        ]));

        return 'document-previews/'.$content->getKey().'/'.$version.'.pdf';
    }

    private function previewFileName(LearningContent $content): string
    {
        if ($content->mime_type === 'application/pdf') {
            return $content->original_file_name;
        }

        return pathinfo($content->original_file_name, PATHINFO_FILENAME).'.pdf';
    }

    private function fileUrl(string $path): string
    {
        $normalizedPath = str_replace('\\', '/', $path);
        $urlPath = str_starts_with($normalizedPath, '/') ? $normalizedPath : '/'.$normalizedPath;

        return 'file://'.$urlPath;
    }
}
