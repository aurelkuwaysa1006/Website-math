# Objective

Menyediakan fitur **Impor CSV** di Panel Guru agar Bu Irma dapat mengimpor data siswa dan penempatan rombel secara massal dari berkas CSV (hasil ekspor Excel) pada tahun ajaran aktif, termasuk pembuatan rombel otomatis bila belum terdaftar.
**Referensi:** Laporan Dokumentasi Produk — `App\Services\StudentImportService`, `App\Exceptions\StudentImportException`, `Admin\StudentController@importForm` & `import` *(Catatan: menu CRUD Data Siswa sudah dihapus; hanya komponen Impor CSV yang dipertahankan, sementara route impor belum didaftarkan di `routes/web.php`)*

# Acceptance Criteria

- [x] Service `StudentImportService`, exception `StudentImportException`, method `importForm` & `import` pada `Admin\StudentController`, serta view `resources/views/admin/students/import.blade.php` sudah tersedia di codebase
- [x] Impor CSV mendukung pemisah koma (`,`) atau titik koma (`;`), pembersihan BOM UTF-8, serta alias kolom header (`nis`/`nisn`/`no induk`, `nama`/`nama siswa`/`name`, `rombel`/`kelas`, `rayon`)
- [x] Rombel yang belum ada pada tahun ajaran terpilih dibuat otomatis di tabel `rombels`
- [x] NIS yang sudah terdaftar diperbarui (`name`, `rayon`) dan `student_enrollments` dipindahkan ke rombel sesuai berkas melalui `updateOrCreate`
- [x] Seluruh baris valid diproses dalam `DB::transaction()` dan mengembalikan ringkasan jumlah (`created`, `updated`, `rombels_created`, `failed`) beserta maksimal 10 pesan error baris
- [ ] Route impor CSV didaftarkan di `routes/web.php` (dengan tujuan redirect akhir yang tidak lagi mengarah ke `admin.siswa.index`) dan ditambahkan feature/unit test khusus `StudentImportService`

**Out of scope:** Menu daftar/pencarian/edit/hapus Data Siswa di Panel Guru, pembuatan akun login siswa otomatis, impor format `.xlsx` langsung

---

# Table

**Table name:** `siswas`, `student_enrollments`, `rombels`, `tahun_ajarans`

**Model:** `App\Models\Student` (`protected $table = 'siswas'`), `App\Models\StudentEnrollment`, `App\Models\Rombel`, `App\Models\AcademicYear`

**Migration:** `2026_11_29_021947_create_students_table.php`, `2026_11_29_021948_create_student_enrollments_table.php`, `2026_11_29_021946_create_rombels_table.php`

**Relasi:** `Student hasMany StudentEnrollment`; `StudentEnrollment belongsTo Student`, `belongsTo AcademicYear`, `belongsTo Rombel`; `Rombel belongsTo AcademicYear`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| siswas.id | bigint (PK) | No | auto_increment | ID unik siswa |
| siswas.nis | string(32) | No | - | Kunci pencarian upsert siswa (unik) |
| siswas.name | string(160) | No | - | Nama lengkap siswa dari kolom `nama`/`nama siswa`/`name` |
| siswas.rayon | string(100) | No | - | Rayon siswa dari kolom `rayon` |
| rombels.academic_year_id | bigint (FK) | No | - | Tahun ajaran aktif tempat rombel otomatis dibuat |
| rombels.name | string(100) | No | - | Nama rombel dari kolom `rombel`/`kelas` (unik per tahun ajaran) |
| student_enrollments.student_id | bigint (FK) | No | - | Relasi ke `siswas.id` (`cascadeOnDelete`) |
| student_enrollments.academic_year_id | bigint (FK) | No | - | Unik bersama `student_id` (`restrictOnDelete`) |
| student_enrollments.rombel_id | bigint (FK) | No | - | Penempatan rombel siswa untuk tahun ajaran terpilih (`restrictOnDelete`) |

# Controller & Route

**Controller:** `App\Http\Controllers\Admin\StudentController@importForm`, `StudentController@import`

**Service & Exception:** `App\Services\StudentImportService`, `App\Exceptions\StudentImportException`

| Method | URL (Rencana / Belum Didaftarkan di `routes/web.php`) | Route name (Diacu View `import.blade.php`) | Middleware |
| --- | --- | --- | --- |
| GET | `/admin/impor-csv` | `admin.siswa.import` | `web`, `auth`, `admin` |
| POST | `/admin/impor-csv` | `admin.siswa.import.store` | `web`, `auth`, `admin` |

**Validasi:**

- Request (`StudentController@import`):
  - `academic_year_id`: `required`, `integer`, `exists:tahun_ajarans,id`
  - `file`: `required`, `file`, `mimes:csv,txt`, `max:2048` (maks. 2 MB)
- Validasi per baris CSV (`StudentImportService@rowValues`):
  - Tahun ajaran terpilih tidak boleh berstatus arsip (`is_archived === false`)
  - Baris pertama wajib memuat seluruh kolom: `nis`, `nama`, `rombel`, `rayon` (mendukung alias)
  - `nis`: wajib diisi, maks. 32 karakter, tidak boleh duplikat di dalam satu berkas
  - `nama`: wajib diisi, maks. 160 karakter
  - `rombel`: wajib diisi, maks. 100 karakter
  - `rayon`: wajib diisi, maks. 100 karakter (isi `-` bila belum ada)

**Hak akses:** Hanya admin terautentikasi (`auth`, `admin`).

# View (Blade)

**File:** `resources/views/admin/students/import.blade.php`

**Komponen:**

- Form multipart (`enctype="multipart/form-data"`) berisi dropdown `academic_year_id` (tahun ajaran aktif) dan input file `accept=".csv,text/csv"`
- Panel panduan cara menyiapkan berkas CSV dari Excel (format header `nis, nama, rombel, rayon`, auto-create rombel, deteksi delimiter otomatis, batas 2 MB)
- Flash notice sukses & daftar `session('import_errors')` pada `resources/views/layouts/admin.blade.php`

# Flow

1. Admin membuka halaman form Impor CSV, memilih tahun ajaran aktif, dan memilih berkas `.csv` (maks. 2 MB) lalu menekan "Impor siswa".
2. `StudentController@import` memvalidasi input request lalu memanggil `StudentImportService::importFromFile($realPath, $academicYear)`.
3. `StudentImportService` memastikan tahun ajaran belum diarsipkan, membaca berkas CSV dengan deteksi delimiter otomatis (`,` atau `;`), menghapus BOM UTF-8, dan memetakan alias kolom header.
4. Di dalam `DB::transaction()`, setiap baris non-kosong divalidasi: baris gagal dicatat ke `errors` (maks. 10 pesan) sementara baris valid dilakukan upsert ke `siswas`, auto-create `rombels` jika belum ada, dan `updateOrCreate` pada `student_enrollments`.
5. Controller membentuk pesan ringkasan hasil impor (`created`, `updated`, `rombels_created`, `failed`) dan mengembalikannya via flash session `status` dan `import_errors`.

# Code

**`app/Http/Controllers/Admin/StudentController.php`**

```php
public function import(Request $request): RedirectResponse
{
    $validated = $request->validate([
        'academic_year_id' => ['required', 'integer', 'exists:tahun_ajarans,id'],
        'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
    ]);

    $academicYear = AcademicYear::query()->whereKey($validated['academic_year_id'])->firstOrFail();

    try {
        $summary = $this->studentImports->importFromFile(
            $request->file('file')->getRealPath(),
            $academicYear,
        );
    } catch (StudentImportException $exception) {
        throw ValidationException::withMessages(['file' => $exception->getMessage()]);
    }

    $status = sprintf(
        'Impor selesai: %d siswa baru, %d siswa diperbarui, %d rombel baru dibuat.',
        $summary['created'],
        $summary['updated'],
        $summary['rombels_created'],
    );

    if ($summary['failed'] > 0) {
        $status .= sprintf(' %d baris gagal diimpor.', $summary['failed']);
    }

    return to_route('admin.siswa.index')
        ->with('status', $status)
        ->with('import_errors', $summary['errors']);
}
```

**`app/Services/StudentImportService.php`**

```php
private const HEADER_ALIASES = [
    'nis' => ['nis', 'nisn', 'no induk'],
    'nama' => ['nama', 'nama siswa', 'name'],
    'rombel' => ['rombel', 'kelas'],
    'rayon' => ['rayon'],
];

public function importFromFile(string $path, AcademicYear $academicYear): array
{
    if ($academicYear->is_archived) {
        throw new StudentImportException('Tahun ajaran yang dipilih sudah diarsipkan.');
    }

    [$header, $rows] = $this->readCsv($path);
    $columns = $this->mapColumns($header);
    // ... DB::transaction() untuk validasi baris, upsert siswas, auto-create rombels, dan enrollments
}
```

---

# Edge Cases

- Berkas CSV dari Excel Indonesia memakai pemisah titik koma (`;`) atau karakter BOM UTF-8 (`\xEF\xBB\xBF`): otomatis terdeteksi di `readCsv()` dan dibersihkan di `mapColumns()`.
- Berkas kosong atau hanya berisi baris header tanpa data: melempar `StudentImportException` dan ditampilkan sebagai error validasi pada field `file`.
- NIS muncul lebih dari sekali dalam satu berkas CSV: baris duplikat dilewati dan dilaporkan pada `errors` (dibatasi maksimal 10 pesan).
- Tahun ajaran terpilih sudah diarsipkan: ditolak dengan pesan *"Tahun ajaran yang dipilih sudah diarsipkan."*
- Karena menu Data Siswa sudah dihapus, tombol Kembali/Batal pada `import.blade.php` dan `to_route('admin.siswa.index')` pada `StudentController@import` perlu disesuaikan (mis. ke `admin.rombel.index` atau kembali ke form impor) sebelum route diaktifkan.

# Testing

- [x] Migrasi `siswas`, `rombels`, dan `student_enrollments` berjalan bersih pada test suite
- [ ] Unit/Feature test untuk `StudentImportService` (CSV valid koma & titik koma, BOM UTF-8, upsert NIS, auto-create rombel, NIS duplikat, header tidak lengkap, tahun ajaran arsip)
- [ ] Feature test untuk endpoint unggah CSV (admin berhasil, non-admin ditolak `403`, file non-CSV atau > 2 MB ditolak)

# Deployment

- [x] `php artisan migrate` (tabel `siswas`, `rombels`, dan `student_enrollments` sudah tersedia)
- [ ] Daftarkan route impor CSV di `routes/web.php` dan perbarui target redirect `admin.siswa.index` saat fitur diaktifkan
- [ ] `php artisan optimize:clear`

- **Rollback:** Nonaktifkan route impor CSV di `routes/web.php` tanpa menghapus tabel agar data historis rombel & enrollment tetap utuh.

# Changelog & Catatan

- 2026-11-29: Pembuatan `StudentImportService`, `StudentImportException`, method `importForm`/`import`, serta view `resources/views/admin/students/import.blade.php`.
- 2026-12-07: Ruang lingkup dokumen disederhanakan khusus untuk fitur **Impor CSV** karena menu Data Siswa sudah dihapus dari sistem.

# Definition of Done

- [ ] Sesuai acceptance criteria (route impor & penyesuaian target redirect belum diaktifkan)
- [x] Service, exception, method controller impor, dan view `import.blade.php` sudah tersedia di codebase
- [ ] Testing fitur impor CSV selesai
- [x] Dokumen ini diperbarui
