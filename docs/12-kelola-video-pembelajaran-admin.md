# Objective

Menyediakan halaman pengelolaan Video Pembelajaran di Panel Guru (`/admin/video`) agar Bu Irma dapat mengunggah berkas video langsung (MP4, WebM, OGG, MOV hingga 50 MB) ke storage privat dan menghapus video yang tidak lagi diperlukan.
**Referensi:** `Admin\VideoController`, `VideoGalleryTest`, migrasi `2026_12_06_193639_create_videos_table.php`

# Acceptance Criteria

- [x] Halaman `/admin/video` hanya dapat diakses admin terautentikasi (`auth`, `admin`)
- [x] Admin dapat mengunggah video baru dengan judul wajib, deskripsi opsional, dan file video berformat `mp4`, `webm`, `ogg`, atau `mov` (maksimal 50 MB)
- [x] File non-video (misalnya `.pdf`) ditolak validasi dan tidak tersimpan ke database maupun storage
- [x] Berkas video disimpan privat di direktori `videos` pada disk `local` melalui `PrivateFileStore` dan langsung tampil di galeri `/video` siswa
- [x] Admin dapat menghapus video beserta berkas fisiknya dari disk `local`

**Out of scope:** Edit metadata video setelah unggah, kompresi/transcoding video otomatis, upload video di atas 50 MB secara chunked

---

# Table

**Table name:** `videos`

**Model:** `App\Models\Video`

**Migration:** `2026_12_06_193639_create_videos_table.php`

**Relasi:** -

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint (PK) | No | auto_increment | ID unik video |
| title | string(180) | No | - | Judul video |
| description | text | Yes | null | Deskripsi opsional (maks. 1.000 karakter) |
| file_path | string(255) | No | - | Path berkas di disk `local` (`videos/...`) |
| original_file_name | string(255) | No | - | Nama asli berkas yang diunggah |
| mime_type | string(150) | No | - | MIME type terdeteksi |
| file_size | unsignedBigInteger | No | - | Ukuran berkas dalam byte |
| created_at | timestamp | Yes | null | Tanggal diunggah |
| updated_at | timestamp | Yes | null | Tanggal diperbarui |

# Controller & Route

**Controller:** `App\Http\Controllers\Admin\VideoController` (`index`, `store`, `destroy`)

**Service:** `App\Services\PrivateFileStore`

| Method | URL | Route name | Middleware |
| --- | --- | --- | --- |
| GET | `/admin/video` | `admin.videos.index` | `web`, `auth`, `admin` |
| POST | `/admin/video` | `admin.videos.store` | `web`, `auth`, `admin` |
| DELETE | `/admin/video/{video}` | `admin.videos.destroy` | `web`, `auth`, `admin` |

**Validasi:**

- `title`: `required`, `string`, `max:180`
- `description`: `nullable`, `string`, `max:1000`
- `file`: `required`, `file`, `mimes:mp4,webm,ogg,mov`, `max:51200`

**Hak akses:** Hanya admin terautentikasi (`auth`, `admin`).

# View (Blade)

**File:** `resources/views/admin/videos/index.blade.php`

**Komponen:**

- Form unggah video baru (`.admin-form`, `enctype="multipart/form-data"`) langsung di bagian atas halaman
- Tabel daftar video terunggah (`.admin-table`) menampilkan judul, ukuran file, tanggal unggah, tombol hapus (`data-confirm`), dan pagination 12 item per halaman

# Flow

1. Admin membuka menu **Video** (`/admin/video`).
2. Admin mengisi judul, deskripsi opsional, memilih file video (`mp4`/`webm`/`ogg`/`mov`), lalu menekan "Unggah video".
3. `VideoController@store` memvalidasi format & ukuran file, menyimpan file ke disk `local` (`videos/`) lewat `PrivateFileStore`, lalu membuat record `Video`.
4. Admin diarahkan kembali ke `/admin/video` dengan pesan sukses; video otomatis muncul di `/video` siswa.
5. Saat admin menghapus video, `VideoController@destroy` menghapus berkas fisik lewat `PrivateFileStore::delete()` dan menghapus record dari tabel `videos`.

# Code

**`routes/web.php`**

```php
Route::get('/video', [VideoController::class, 'index'])->name('videos.index');
Route::post('/video', [VideoController::class, 'store'])->name('videos.store');
Route::delete('/video/{video}', [VideoController::class, 'destroy'])
    ->name('videos.destroy');
```

**`app/Http/Controllers/Admin/VideoController.php`**

```php
public function store(Request $request): RedirectResponse
{
    $validated = $request->validate([
        'title' => ['required', 'string', 'max:180'],
        'description' => ['nullable', 'string', 'max:1000'],
        'file' => ['required', 'file', 'mimes:mp4,webm,ogg,mov', 'max:51200'],
    ]);

    $fileData = $this->fileStore->store($validated['file'], 'videos');

    Video::query()->create([
        'title' => $validated['title'],
        'description' => $validated['description'] ?? null,
    ] + $fileData);

    return to_route('admin.videos.index')
        ->with('status', 'Video berhasil diunggah dan tampil di halaman Video siswa.');
}
```

---

# Edge Cases

- Admin mengunggah file non-video seperti `.pdf` atau `.docx`: ditolak oleh rule `mimes:mp4,webm,ogg,mov` dan tabel `videos` tetap bersih.
- Ukuran video melebihi 50 MB: ditolak validasi `max:51200` (juga memerlukan konfigurasi `upload_max_filesize=50M` dan `post_max_size` di `php.ini`).
- File fisik sudah hilang sebelum tombol hapus diklik: `PrivateFileStore::delete()` mengecek `$disk->exists($path)` terlebih dahulu sehingga penghapusan record tetap berjalan tanpa error.

# Testing

- [x] Admin dapat mengunggah video dan berkas tersimpan di disk `local` (`VideoGalleryTest::test_admin_can_upload_a_video_for_the_student_gallery`)
- [x] Unggahan file non-video ditolak validasi (`VideoGalleryTest::test_video_upload_rejects_non_video_files`)
- [x] Admin dapat menghapus video beserta berkas fisiknya dari storage (`VideoGalleryTest::test_admin_can_delete_an_uploaded_video_and_its_file`)

# Deployment

- [x] `php artisan migrate`
- [x] Pastikan `upload_max_filesize=50M` dan `post_max_size=55M` aktif di PHP server
- [x] `php artisan optimize:clear`

- **Rollback:** Hapus 3 route `admin.videos.*`, `Admin\VideoController`, view `resources/views/admin/videos/index.blade.php`, dan rollback migrasi `videos`.

# Changelog & Catatan

- 2026-12-06: Implementasi penuh pengelolaan unggah & hapus video pembelajaran di Panel Guru.
- 2026-12-07: Verifikasi test suite `VideoGalleryTest` lulus dan penyusunan tiket engineering docs.

# Definition of Done

- [x] Sesuai acceptance criteria
- [x] Implementasi sudah terintegrasi di codebase
- [x] Testing selesai (`php artisan test --compact` lulus)
- [x] Dokumen ini diperbarui
