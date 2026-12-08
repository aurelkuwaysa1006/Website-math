# Objective

Menyediakan mekanisme unduh (`attachment`) dan pratinjau langsung (`inline` PDF) untuk berkas pembelajaran (PDF, DOCX, PPTX) yang disimpan secara privat di disk `local`, termasuk konversi lokal DOCX/PPTX ke PDF menggunakan LibreOffice headless dengan cache versi hash sehingga berkas tidak pernah dikirim ke layanan viewer eksternal.
**Referensi:** README.md (Konfigurasi LibreOffice & `DOCUMENT_PREVIEW_BINARY`), `PublicFileController`, `LearningContentPreviewService`, `PrivateFileStore`

# Acceptance Criteria

- [x] Siswa dapat mengunduh berkas utama konten pembelajaran melalui `/berkas/{learningContent}` dengan header `Content-Disposition: attachment`
- [x] Siswa dapat membuka pratinjau inline melalui `/berkas/{learningContent}/buka` dengan header `Content-Type: application/pdf`, `Content-Disposition: inline`, dan `X-Content-Type-Options: nosniff`
- [x] Berkas PDF disajikan langsung dari storage privat tanpa konversi
- [x] Berkas DOCX dan PPTX dikonversi secara lokal memakai LibreOffice headless (`soffice`), disimpan di cache `document-previews/{id}/{sha256}.pdf`, dan dipakai ulang pada permintaan berikutnya
- [x] Cache pratinjau lama otomatis dihapus saat berkas konten diperbarui atau dihapus oleh admin
- [x] Kunci jawaban (`answer_key_path`) tidak dapat diakses melalui endpoint publik ini

**Out of scope:** Pratinjau dokumen menggunakan viewer pihak ketiga (Google Docs Viewer / Office Online), watermarking PDF

---

# Table

**Table name:** `learning_contents` (tidak ada tabel terpisah; cache pratinjau disimpan di filesystem `storage/app/private/document-previews/{id}/`)

**Model:** `App\Models\LearningContent`

**Migration:** `2026_11_29_021949_create_learning_contents_table.php`

**Relasi:** -

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint (PK) | No | auto_increment | Dipakai sebagai subfolder cache `document-previews/{id}` |
| type | string(32) | No | - | Harus termasuk dalam `LearningContent::TYPES` |
| file_path | string(255) | No | - | Path berkas utama di disk `local` |
| original_file_name | string(255) | No | - | Nama file saat unduh & penentu ekstensi pratinjau |
| mime_type | string(150) | No | - | Diverifikasi cocok dengan ekstensi pada `supportsPreview()` |
| file_size | unsignedBigInteger | No | - | Bagian input hash `sha256` untuk cache key pratinjau |

# Controller & Route

**Controller:** `App\Http\Controllers\PublicFileController@__invoke`, `PublicFileController@preview`

**Service:** `App\Services\LearningContentPreviewService`, `App\Services\PrivateFileStore`

| Method | URL | Route name | Middleware |
| --- | --- | --- | --- |
| GET | `/berkas/{learningContent}` | `student.files.show` | `web` |
| GET | `/berkas/{learningContent}/buka` | `student.files.preview` | `web` |

**Validasi:**

- `in_array($learningContent->type, LearningContent::TYPES, true)` harus bernilai `true` (selain itu `404`)
- File fisik di `Storage::disk('local')` harus ada (selain itu `404`)
- Untuk pratinjau, `$learningContent->supportsPreview()` memvalidasi kesesuaian ekstensi (`pdf`, `docx`, `pptx`) dengan MIME type resminya

**Hak akses:** Publik untuk berkas utama konten pembelajaran (`file_path`). Berkas fisik tersimpan di disk privat `local` sehingga tidak bisa diakses langsung lewat URL `public/storage`.

# View (Blade)

**File:** `resources/views/student/home.blade.php`, `resources/views/student/content-index.blade.php`

**Komponen:** Tombol "Buka berkas ↗" (`target="_blank" rel="noopener"`, tampil jika `$content->supportsPreview()`) dan tombol "Unduh berkas ↓"

# Flow

1. Siswa menekan tombol **Unduh berkas** (`/berkas/{learningContent}`) atau **Buka berkas** (`/berkas/{learningContent}/buka`).
2. Untuk unduh, `PublicFileController::__invoke` memeriksa tipe & keberadaan file di disk `local` lalu mengembalikan `StreamedResponse` download dengan nama asli.
3. Untuk pratinjau, `LearningContentPreviewService@response` memeriksa `supportsPreview()` dan keberadaan file.
4. Jika `mime_type === 'application/pdf'`, file langsung di-stream secara `inline` dengan header `application/pdf` dan `X-Content-Type-Options: nosniff`.
5. Jika DOCX/PPTX, service menghitung `cachePath` berbasis hash `sha256(file_path|file_size|mime_type)`. Jika belum ada di cache, service menyalin file ke folder kerja sementara UUID, menjalankan LibreOffice headless (`--headless --convert-to pdf`) dengan profil tetap (dan fallback profil segar jika terkunci), menyimpan PDF ke cache, lalu menghapus folder kerja sementara.
6. Hasil PDF dari cache dikirim sebagai `StreamedResponse` `inline`.

# Code

**`routes/web.php`**

```php
Route::get('/berkas/{learningContent}/buka', [PublicFileController::class, 'preview'])
    ->name('student.files.preview');
Route::get('/berkas/{learningContent}', PublicFileController::class)->name('student.files.show');
```

**`app/Http/Controllers/PublicFileController.php`**

```php
public function preview(
    LearningContent $learningContent,
    LearningContentPreviewService $previewService,
): StreamedResponse {
    abort_unless(in_array($learningContent->type, LearningContent::TYPES, true), 404);
    abort_unless($learningContent->supportsPreview(), 404);

    return $previewService->response($learningContent);
}
```

**`app/Services/LearningContentPreviewService.php`**

```php
$cachePath = $this->cachePath($content);

if (! $disk->exists($cachePath)) {
    $this->convertToPdf($content, $cachePath);
}

return $disk->response($cachePath, $previewName, $headers, 'inline');
```

---

# Edge Cases

- File sumber hilang di disk `local`: mengembalikan `404 Not Found`.
- Profil LibreOffice bersama terkunci oleh konversi paralel: service otomatis mencoba ulang satu kali menggunakan profil sementara baru di folder kerja UUID.
- Environment Windows (Laragon/dotenv) membuat LibreOffice gagal menulis output (`Io Write`): service mengirimkan whitelist environment bersih (`PATH`, `SYSTEMROOT`, `WINDIR`, `COMSPEC`, `TEMP`, `TMP`) saat `PHP_OS_FAMILY === 'Windows'`.
- LibreOffice tidak terpasang, timeout (> 90 detik), atau gagal menghasilkan PDF: mencatat log error terperinci dan mengembalikan `503 Service Unavailable` dengan pesan ramah *"Pratinjau berkas belum tersedia. Silakan unduh berkasnya."*
- Folder kerja sementara selalu dibersihkan di blok `finally`.

# Testing

- [x] Unduh berkas utama mengembalikan `200 OK` dengan header `Content-Disposition: attachment` (`PublicPortalTest::test_students_can_download_primary_content_without_exposing_its_answer_key`)
- [x] Pratinjau PDF mengembalikan `inline`, `Content-Type: application/pdf`, dan `X-Content-Type-Options: nosniff` (`PublicPortalTest::test_students_can_preview_pdf_and_office_content_inline_and_still_download_them`)
- [x] Pratinjau PPTX menjalankan proses konversi LibreOffice sekali, menyimpan cache di `document-previews/{id}/`, dan permintaan kedua langsung memakai cache tanpa menjalankan konversi ulang

# Deployment

- [x] Pasang LibreOffice pada server jika ingin mengaktifkan pratinjau DOCX/PPTX
- [x] Atur `DOCUMENT_PREVIEW_BINARY` di `.env` bila path `soffice`/`soffice.exe` tidak berada di lokasi default (`config/services.php`)
- [x] Pastikan direktori `storage/app/private` writable oleh user web server
- [x] `php artisan optimize:clear`

- **Rollback:** Nonaktifkan route `student.files.preview` dan hapus tombol "Buka berkas" di view; unduhan langsung (`/berkas/{learningContent}`) tetap berfungsi independen.

# Changelog & Catatan

- 2026-11-29: Implementasi awal `PublicFileController` dan `PrivateFileStore` untuk unduhan berkas privat.
- 2026-12-05: Penambahan `LearningContentPreviewService` dengan konversi LibreOffice lokal, caching berbasis hash, dan pembersihan cache saat update/delete konten.
- 2026-12-06: Perbaikan environment whitelist khusus Windows agar konversi LibreOffice stabil saat dijalankan dari PHP/Laravel.

# Definition of Done

- [x] Sesuai acceptance criteria
- [x] Implementasi sudah terintegrasi di codebase
- [x] Testing selesai (`php artisan test --compact` lulus)
- [x] Dokumen ini diperbarui
