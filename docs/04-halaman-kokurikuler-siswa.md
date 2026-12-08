# Objective

Menyediakan halaman publik **Kokurikuler** (`/kokurikuler`) bagi siswa untuk mengakses materi dan LKPD kegiatan kokurikuler secara umum tanpa batasan tahun ajaran maupun rombel.
**Referensi:** Kebutuhan pengembangan portal siswa untuk konten kegiatan kokurikuler (gabungan `kokurikuler_materi` dan `kokurikuler_lkpd`)

# Acceptance Criteria

- [x] Halaman `/kokurikuler` dapat diakses publik tanpa login
- [x] Menampilkan seluruh konten bertipe `kokurikuler_materi` dan `kokurikuler_lkpd` secara bersamaan
- [x] Panel filter pencarian, tahun ajaran, dan rombel disembunyikan di halaman Kokurikuler agar tampilan ringkas
- [x] Parameter query `academic_year_id` atau `rombel_id` yang dikirim secara manual tetap diabaikan (konten kokurikuler bersifat umum)
- [x] Metadata tahun ajaran dan rombel tidak ditampilkan pada kartu kokurikuler

**Out of scope:** Filter per kelas/rombel pada kokurikuler, pengumpulan laporan kegiatan kokurikuler oleh siswa

---

# Table

**Table name:** `learning_contents`

**Model:** `App\Models\LearningContent`

**Migration:** `2026_11_29_021949_create_learning_contents_table.php`

**Relasi:** `LearningContent belongsTo AcademicYear` (tidak dimuat pada halaman kokurikuler), `LearningContent belongsTo Rombel` (tidak dimuat pada halaman kokurikuler)

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint (PK) | No | auto_increment | ID unik konten |
| type | string(32) | No | - | Disaring untuk `'kokurikuler_materi'` dan `'kokurikuler_lkpd'` |
| title | string(180) | No | - | Judul konten kokurikuler |
| description | text | Yes | null | Deskripsi kegiatan kokurikuler |
| category | string(120) | Yes | null | Kategori opsional |
| file_path | string(255) | No | - | Path berkas privat di storage `local` |
| original_file_name | string(255) | No | - | Nama file asli |
| mime_type | string(150) | No | - | MIME type untuk validasi pratinjau |

# Controller & Route

**Controller:** `App\Http\Controllers\StudentPortalController@cocurricular` (memanggil helper privat `contentIndex()`)

| Method | URL | Route name | Middleware |
| --- | --- | --- | --- |
| GET | `/kokurikuler` | `student.cocurricular` | `web` |

**Validasi:**

- `q`: `nullable`, `string`, `max:100`
- `category`: `nullable`, `string`, `max:120`
- `academic_year_id` dan `rombel_id` sengaja tidak masuk daftar aturan validasi maupun query filter ketika `$isCocurricular === true`.

**Hak akses:** Publik (tanpa login).

# View (Blade)

**File:** `resources/views/student/content-index.blade.php`

**Komponen:**

- Menggunakan view bersama `student.content-index` dengan pengecualian `@unless ($title === 'Kokurikuler')` untuk menyembunyikan form `.filter-panel` dan blok `.resource-meta` (tahun ajaran & rombel)
- Grid kartu berkas kokurikuler dengan tombol pratinjau & unduh serta pagination 12 item per halaman

# Flow

1. Siswa membuka menu **Kokurikuler** (`/kokurikuler`).
2. `StudentPortalController@cocurricular` memanggil `contentIndex()` dengan tipe `['kokurikuler_materi', 'kokurikuler_lkpd']` dan judul `'Kokurikuler'`.
3. Karena `$isCocurricular` bernilai `true`, query tidak menerapkan filter `academic_year_id`/`rombel_id` dan tidak memuat data dropdown tahun ajaran/rombel.
4. Halaman menampilkan daftar materi dan LKPD kokurikuler terbaru untuk dibuka atau diunduh siswa.

# Code

**`routes/web.php`**

```php
Route::get('/kokurikuler', [StudentPortalController::class, 'cocurricular'])->name('student.cocurricular');
```

**`app/Http/Controllers/StudentPortalController.php`**

```php
public function cocurricular(Request $request): View
{
    return $this->contentIndex(
        $request,
        ['kokurikuler_materi', 'kokurikuler_lkpd'],
        'Kokurikuler',
    );
}
```

**`resources/views/student/content-index.blade.php`**

```blade
@unless ($title === 'Kokurikuler')
    <form class="filter-panel" method="GET" action="{{ url()->current() }}">
        ...
    </form>
@endunless
```

---

# Edge Cases

- Konten kokurikuler di database masih memiliki nilai `academic_year_id` atau `rombel_id` lama: tetap tampil untuk semua siswa dan metadata tahun ajaran/rombel tidak dirender.
- User mengirim query `?academic_year_id=1&rombel_id=2` secara manual di URL `/kokurikuler`: parameter diabaikan sehingga seluruh konten kokurikuler tetap tampil.
- Belum ada konten kokurikuler: halaman menampilkan empty state secara aman.

# Testing

- [x] Halaman `/kokurikuler` dapat diakses tanpa login (`PublicPortalTest::test_student_pages_are_public_and_render_without_login`)
- [x] Form filter (`.filter-panel`, input `q`, tombol `Terapkan`) tersembunyi di `/kokurikuler` (`PublicPortalTest::test_cocurricular_page_hides_its_filter_controls`)
- [x] Konten kokurikuler bersifat umum dan tidak terfilter oleh `academic_year_id` maupun `rombel_id` (`PublicPortalTest::test_cocurricular_content_is_general_and_not_limited_to_a_year_or_rombel`)
- [x] Konten kokurikuler yang dibuat admin langsung tampil di `/kokurikuler` (`AdminWorkflowTest::test_admin_manages_kokurikuler_contents`)

# Deployment

- [x] `php artisan migrate`
- [x] `php artisan optimize:clear`

- **Rollback:** Hapus route `student.cocurricular`, method `cocurricular()`, dan tautan Kokurikuler di `layouts/student.blade.php`.

# Changelog & Catatan

- 2026-12-05: Penambahan halaman Kokurikuler yang menggabungkan `kokurikuler_materi` dan `kokurikuler_lkpd`.
- 2026-12-06: Penyembunyian kontrol filter dan metadata tahun ajaran/rombel agar konten kokurikuler murni bersifat umum.
- 2026-12-07: Verifikasi test suite dan penyusunan tiket engineering docs.

# Definition of Done

- [x] Sesuai acceptance criteria
- [x] Implementasi sudah terintegrasi di codebase
- [x] Testing selesai (`php artisan test --compact` lulus)
- [x] Dokumen ini diperbarui
