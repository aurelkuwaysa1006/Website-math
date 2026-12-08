<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateFileStore
{
    /**
     * @return array{file_path: string, original_file_name: string, mime_type: string, file_size: int}
     */
    public function store(UploadedFile $file, string $directory): array
    {
        $path = $file->store($directory, 'local');
        $mimeType = $file->getMimeType();
        $fileSize = $file->getSize();

        if (! is_string($path) || ! is_string($mimeType) || ! is_int($fileSize)) {
            throw new RuntimeException('File unggahan tidak dapat disimpan dengan benar.');
        }

        return [
            'file_path' => $path,
            'original_file_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
        ];
    }

    public function delete(?string $path): void
    {
        if ($path === null) {
            return;
        }

        $disk = Storage::disk('local');

        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new RuntimeException('File tersimpan tidak dapat dihapus.');
        }
    }

    public function download(string $path, string $originalFileName): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $originalFileName);
    }
}
