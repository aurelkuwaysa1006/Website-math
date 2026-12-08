<?php

namespace App\Services;

use App\Exceptions\StudentImportException;
use App\Models\AcademicYear;
use App\Models\Rombel;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class StudentImportService
{
    /**
     * Judul kolom alternatif yang dikenali di baris pertama berkas CSV.
     *
     * @var array<string, list<string>>
     */
    private const HEADER_ALIASES = [
        'nis' => ['nis', 'nisn', 'no induk'],
        'nama' => ['nama', 'nama siswa', 'name'],
        'rombel' => ['rombel', 'kelas'],
        'rayon' => ['rayon'],
    ];

    /**
     * Impor siswa dari berkas CSV per rombel.
     *
     * Rombel yang belum ada dibuat otomatis di tahun ajaran terpilih, dan NIS
     * yang sudah terdaftar diperbarui lalu dipindahkan ke rombel sesuai berkas.
     *
     * @return array{created: int, updated: int, rombels_created: int, failed: int, errors: list<string>}
     */
    public function importFromFile(string $path, AcademicYear $academicYear): array
    {
        if ($academicYear->is_archived) {
            throw new StudentImportException('Tahun ajaran yang dipilih sudah diarsipkan.');
        }

        [$header, $rows] = $this->readCsv($path);
        $columns = $this->mapColumns($header);

        $summary = [
            'created' => 0,
            'updated' => 0,
            'rombels_created' => 0,
            'failed' => 0,
            'errors' => [],
        ];
        $seenNis = [];

        DB::transaction(function () use ($rows, $columns, $academicYear, &$summary, &$seenNis): void {
            foreach ($rows as $index => $row) {
                $line = $index + 2;

                try {
                    $data = $this->rowValues($row, $columns, $line, $seenNis);
                } catch (StudentImportException $exception) {
                    $summary['failed']++;

                    if (count($summary['errors']) < 10) {
                        $summary['errors'][] = $exception->getMessage();
                    }

                    continue;
                }

                if ($data === null) {
                    continue;
                }

                $this->upsertStudent($data, $academicYear, $summary);
            }
        });

        return $summary;
    }

    /**
     * @return array{0: list<string>, 1: list<list<string>>}
     */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new StudentImportException('Berkas CSV tidak dapat dibaca.');
        }

        try {
            $firstLine = fgets($handle);

            if ($firstLine === false) {
                throw new StudentImportException('Berkas CSV kosong.');
            }

            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
            rewind($handle);

            $rows = [];

            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $rows[] = array_map(
                    static fn ($value): string => trim((string) $value, " \t\x00\"'"),
                    $row,
                );
            }
        } finally {
            fclose($handle);
        }

        if (count($rows) < 2) {
            throw new StudentImportException('Berkas CSV tidak berisi data siswa.');
        }

        return [$rows[0], array_slice($rows, 1)];
    }

    /**
     * @param  list<string>  $header
     * @return array{nis: int, nama: int, rombel: int, rayon: ?int}
     */
    private function mapColumns(array $header): array
    {
        $normalized = array_map(
            static fn (string $value): string => mb_strtolower(str_replace("\xEF\xBB\xBF", '', $value)),
            $header,
        );

        $columns = [];

        foreach (self::HEADER_ALIASES as $key => $aliases) {
            $columns[$key] = null;

            foreach ($aliases as $alias) {
                $found = array_search($alias, $normalized, true);

                if ($found !== false) {
                    $columns[$key] = $found;

                    break;
                }
            }
        }

        $missing = array_filter([
            $columns['nis'] === null ? 'nis' : null,
            $columns['nama'] === null ? 'nama' : null,
            $columns['rombel'] === null ? 'rombel' : null,
            $columns['rayon'] === null ? 'rayon' : null,
        ]);

        if ($missing !== []) {
            throw new StudentImportException(
                'Kolom '.implode(', ', $missing).' tidak ditemukan di baris pertama berkas.',
            );
        }

        return $columns;
    }

    /**
     * @param  list<string>  $row
     * @param  array{nis: int, nama: int, rombel: int, rayon: ?int}  $columns
     * @param  array<string, true>  $seenNis
     * @return array{nis: string, nama: string, rombel: string, rayon: string}|null
     */
    private function rowValues(array $row, array $columns, int $line, array &$seenNis): ?array
    {
        $nis = $row[$columns['nis']] ?? '';
        $nama = $row[$columns['nama']] ?? '';
        $rombel = $row[$columns['rombel']] ?? '';
        $rayon = $columns['rayon'] !== null ? ($row[$columns['rayon']] ?? '') : '';

        if ($nis === '' && $nama === '' && $rombel === '' && $rayon === '') {
            return null;
        }

        if ($nis === '') {
            throw new StudentImportException("Baris {$line}: NIS wajib diisi.");
        }

        if (mb_strlen($nis) > 32) {
            throw new StudentImportException("Baris {$line}: NIS melebihi 32 karakter.");
        }

        if (isset($seenNis[$nis])) {
            throw new StudentImportException("Baris {$line}: NIS {$nis} ditulis dua kali dalam berkas.");
        }

        if ($nama === '') {
            throw new StudentImportException("Baris {$line}: nama wajib diisi.");
        }

        if (mb_strlen($nama) > 160) {
            throw new StudentImportException("Baris {$line}: nama melebihi 160 karakter.");
        }

        if ($rombel === '') {
            throw new StudentImportException("Baris {$line}: rombel wajib diisi.");
        }

        if (mb_strlen($rombel) > 100) {
            throw new StudentImportException("Baris {$line}: nama rombel melebihi 100 karakter.");
        }

        if ($rayon === '') {
            throw new StudentImportException("Baris {$line}: rayon wajib diisi (isi dengan tanda - bila belum ada).");
        }

        if (mb_strlen($rayon) > 100) {
            throw new StudentImportException("Baris {$line}: rayon melebihi 100 karakter.");
        }

        $seenNis[$nis] = true;

        return [
            'nis' => $nis,
            'nama' => $nama,
            'rombel' => $rombel,
            'rayon' => $rayon,
        ];
    }

    /**
     * @param  array{nis: string, nama: string, rombel: string, rayon: string}  $data
     * @param  array{created: int, updated: int, rombels_created: int, failed: int, errors: list<string>}  $summary
     */
    private function upsertStudent(array $data, AcademicYear $academicYear, array &$summary): void
    {
        $student = Student::query()->where('nis', $data['nis'])->first();

        if ($student === null) {
            $student = Student::query()->create([
                'nis' => $data['nis'],
                'name' => $data['nama'],
                'rayon' => $data['rayon'],
            ]);
            $summary['created']++;
        } else {
            $student->update([
                'name' => $data['nama'],
                'rayon' => $data['rayon'],
            ]);
            $summary['updated']++;
        }

        $rombel = Rombel::query()
            ->where('academic_year_id', $academicYear->id)
            ->where('name', $data['rombel'])
            ->first();

        if ($rombel === null) {
            $rombel = Rombel::query()->create([
                'academic_year_id' => $academicYear->id,
                'name' => $data['rombel'],
            ]);
            $summary['rombels_created']++;
        }

        $student->enrollments()->updateOrCreate(
            ['academic_year_id' => $academicYear->id],
            ['rombel_id' => $rombel->id],
        );
    }
}
