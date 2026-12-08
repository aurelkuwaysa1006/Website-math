# Objective

Menyediakan galeri video pembelajaran (`/video`), halaman pemutar video (`/video/{video}`), dan endpoint streaming file video (`/video/{video}/putar`) agar siswa dapat menonton video penjelasan matematika yang diunggah Bu Irma langsung di website tanpa perlu login.
**Referensi:** `VideoGalleryTest`, `StudentPortalController`, migrasi `videos`

# Acceptance Criteria

- [x] Halaman `/video` dapat diakses publik tanpa login dan menampilkan daftar video terbaru dengan pagination 12 item per halaman
- [x] Halaman detail `/video/{video}` menampilkan judul, deskripsi (jika ada), pemutar `<video controls preload="metadata">`, tanggal unggah, dan ukuran berkas dalam MB
- [x] Endpoint `/video/{video}/putar` men-stream berkas video dari disk privat `local` dengan `Content-Type` sesuai berkas
- [x] Jika file video tidak ditemukan di storage, endpoint stream mengembalikan `404`
- [x] Jika belum ada video yang diunggah, halaman `/video` menampilkan empty state yang informatif

**Out of scope:** Embed video eksternal YouTube, komentar video, pelacakan progres tonton per siswa, transcoding multi-resolusi

---

# Table

**Table name:** `videos`

**Model:** `App\Models\Video`

**Migration:** `2026_12_06_193639_create_videos_table.php`

**Relasi:** Tidak berelasi langsung dengan tabel lain

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint (PK) | No | auto_increment | ID unik video |
| title | string(180) | No | - | Judul video pembelajaran |
| description | text | Yes | null | Deskripsi opsional video |
| file_path | string(255) | No | - | Path berkas video di disk `local` (`videos/...`) |
| original_file_name | string(255) | No | - | Nama file asli |
| mime_type | string(150) | No | - | MIME type video (`video/mp4`, `video/webm`, dll.) |
| file_size | unsignedBigInteger | No | - | Ukuran berkas dalam byte |
| created_at | timestamp | Yes | null | Waktu unggah video |
| updated_at | timestamp | Yes | null | Waktu pembaruan terakhir |

# Controller & Route

**Controller:** `App\Http\Controllers\StudentPortalController@videos`, `videoShow`, `videoStream`

| Method | URL | Route name | Middleware |
| --- | --- | --- | --- |
| GET | `/video` | `student.videos` | `web` |
| GET | `/video/{video}` | `student.videos.show` | `web` |
| GET | `/video/{video}/putar` | `student.videos.stream` | `web` |

**Validasi:**

- Route model binding memvalidasi keberadaan ID `{video}` di tabel `videos` (`404` jika tidak ada)
- `videoStream()` memverifikasi keberadaan berkas fisik dengan `Storage::disk('local')->exists($video->file_path)`

**Hak akses:** Publik (tanpa login).

# View (Blade)

**File:** `resources/views/student/videos.blade.php`, `resources/views/student/video-show.blade.php`

**Komponen:**

- `student/videos.blade.php`: grid kartu video (`.assessment-grid`), tombol "Tonton video", pagination, dan `.empty-state` saat daftar kosong
- `student/video-show.blade.php`: tombol "Kembali ke galeri", elemen HTML5 `<video controls preload="metadata">`, informasi tanggal unggah (`translatedFormat('d M Y')`) dan ukuran file dalam MB

# Flow

1. Siswa membuka menu **Video** (`/video`) dari navigasi sidebar atau kartu ruang belajar di beranda.
2. `StudentPortalController@videos` mengambil daftar `Video` terbaru dengan pagination 12 item per halaman.
3. Siswa mengklik **Tonton video** pada salah satu kartu menuju `/video/{video}`.
4. `StudentPortalController@videoShow` merender pemutar video HTML5 yang mengarah ke `/video/{video}/putar`.
5. Browser meminta stream video ke `StudentPortalController@videoStream` yang mengembalikan `Storage::disk('local')->response(...)`.

# Code

**`routes/web.php`**

```php
Route::get('/video', [StudentPortalController::class, 'videos'])->name('student.videos');
Route::get('/video/{video}', [StudentPortalController::class, 'videoShow'])
    ->name('student.videos.show');
Route::get('/video/{video}/putar', [StudentPortalController::class, 'videoStream'])
    ->name('student.videos.stream');
```

**`app/Http/Controllers/StudentPortalController.php`**

```php
public function videos(): View
{
    $videos = Video::query()->latest()->paginate(12);

    return view('student.videos', [
        'videos' => $videos,
    ]);
}

public function videoShow(Video $video): View
{
    return view('student.video-show', [
        'video' => $video,
    ]);
}

public function videoStream(Video $video): StreamedResponse
{
    abort_unless(Storage::disk('local')->exists($video->file_path), 404);

    return Storage::disk('local')->response($video->file_path, $video->original_file_name);
}
```

---

# Edge Cases

- File fisik video terhapus dari disk sementara record masih ada di database: `videoStream()` mengembalikan `404 Not Found`.
- Deskripsi video kosong (`null`): kartu galeri menampilkan fallback `"Video pembelajaran dari Bu Irma."` dan halaman detail menyembunyikan paragraf deskripsi.
- Video berukuran besar (hingga 50 MB): atribut `preload="metadata"` mencegah browser mengunduh seluruh file sebelum siswa menekan play.

# Testing

- [x] Siswa dapat melihat galeri `/video`, membuka halaman `/video/{video}`, dan memutar stream `/video/{video}/putar` dengan header `video/mp4` tanpa login (`VideoGalleryTest::test_students_can_watch_uploaded_videos_without_login`)

# Deployment

- [x] `php artisan migrate` (menjalankan migrasi `2026_12_06_193639_create_videos_table.php`)
- [x] Pastikan direktori `storage/app/private/videos` dapat dibaca/ditulis server
- [x] `php artisan optimize:clear`

- **Rollback:** `php artisan migrate:rollback --step=1` (jika baru dijalankan) dan hapus 3 route `/video*` beserta method di `StudentPortalController`.

# Changelog & Catatan

- 2026-12-06: Implementasi galeri video pembelajaran publik dan streaming video lokal untuk menggantikan kebutuhan video pengantar eksternal.
- 2026-12-07: Verifikasi test suite `VideoGalleryTest` lulus dan penyusunan tiket engineering docs.

# Definition of Done

- [x] Sesuai acceptance criteria
- [x] Implementasi sudah terintegrasi di codebase
- [x] Testing selesai (`php artisan test --compact` lulus)
- [x] Dokumen ini diperbarui
