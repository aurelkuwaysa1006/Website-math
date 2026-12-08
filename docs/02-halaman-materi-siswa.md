# Objective

Menyediakan halaman katalog Materi bagi siswa untuk mencari, menyaring berdasarkan kategori/bab, tahun ajaran, dan rombel, serta membuka atau mengunduh berkas materi matematika dari Bu Irma tanpa perlu login.
**Referensi:** Laporan Dokumentasi Produk — Section 6.1 Materi

# Acceptance Criteria

- [x] Halaman `/materi` dapat diakses publik tanpa login dan hanya menampilkan konten dengan `type = 'materi'`
- [x] Siswa dapat mencari materi berdasarkan judul (`q`)
- [x] Siswa dapat memfilter materi berdasarkan `category`, `academic_year_id`, dan `rombel_id`
- [x] Filter tahun ajaran dan rombel tetap menyertakan materi umum (`academic_year_id` atau `rombel_id` bernilai `null`)
- [x] Dropdown rombel otomatis menyesuaikan dengan tahun ajaran yang dipilih melalui JavaScript
- [x] Daftar materi dipaginasi 12 item per halaman dengan query string tetap dipertahankan

**Out of scope:** Upload materi oleh siswa, komentar atau bookmark materi per akun siswa

---

# Table

**Table name:** `learning_contents`, `tahun_ajarans`, `rombels`

**Model:** `App\Models\LearningContent`, `App\Models\AcademicYear`, `App\Models\Rombel`

**Migration:** `2026_11_29_021949_create_learning_contents_table.php`

**Relasi:** `LearningContent belongsTo AcademicYear`, `LearningContent belongsTo Rombel`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint (PK) | No | auto_increment | ID unik konten |
| type | string(32) | No | - | Nilai `'materi'` untuk halaman ini |
| title | string(180) | No | - | Judul materi, dicari dengan `LIKE` |
| description | text | Yes | null | Deskripsi materi |
| category | string(120) | Yes | null | Bab/kategori materi untuk filter dropdown |
| academic_year_id | bigint (FK) | Yes | null | Relasi ke `tahun_ajarans.id` (`null` = semua tahun ajaran) |
| rombel_id | bigint (FK) | Yes | null | Relasi ke `rombels.id` (`null` = semua rombel) |
| file_path | string(255) | No | - | Lokasi file di storage `local` |
| original_file_name | string(255) | No | - | Nama file asli untuk badge ekstensi & unduhan |
| mime_type | string(150) | No | - | Tipe MIME file |
| file_size | unsignedBigInteger | No | - | Ukuran file dalam byte |

# Controller & Route

**Controller:** `App\Http\Controllers\StudentPortalController@materials` (memanggil helper privat `contentIndex()`)

| Method | URL | Route name | Middleware |
| --- | --- | --- | --- |
| GET | `/materi` | `student.materials` | `web` |

**Validasi:**

- `q`: `nullable`, `string`, `max:100`
- `category`: `nullable`, `string`, `max:120`
- `academic_year_id`: `nullable`, `integer`, `exists:tahun_ajarans,id`
- `rombel_id`: `nullable`, `integer`, `exists:rombels,id`

**Hak akses:** Publik (tanpa login).

# View (Blade)

**File:** `resources/views/student/content-index.blade.php`

**Komponen:**

- Form filter `.filter-panel` dengan input pencarian `q`, dropdown `category`, `#academic-year-select`, `#rombel-select`, tombol "Terapkan", dan tautan "Hapus filter"
- Header jumlah hasil (`$contents->total()`)
- Grid kartu materi (`.resource-grid`) dengan badge tipe file, kategori, metadata tahun ajaran/rombel, tombol "Buka berkas" & "Unduh berkas"
- Pagination Laravel (`$contents->links()`)

# Flow

1. Siswa membuka menu **Materi** (`/materi`).
2. `StudentPortalController@materials` meneruskan tipe `['materi']` ke `contentIndex()`.
3. Controller memvalidasi parameter query filter (`q`, `category`, `academic_year_id`, `rombel_id`).
4. Query Eloquent mengambil `LearningContent` bertipe `materi` beserta relasi `academicYear` dan `rombel`, diurutkan terbaru, dipaginasi 12 per halaman.
5. Jika siswa memilih tahun ajaran di form filter, `resources/js/app.js` menyembunyikan opsi rombel yang bukan milik tahun ajaran tersebut.
6. Siswa membuka pratinjau berkas di tab baru atau mengunduhnya.

# Code

**`routes/web.php`**

```php
Route::get('/materi', [StudentPortalController::class, 'materials'])->name('student.materials');
```

**`app/Http/Controllers/StudentPortalController.php`**

```php
public function materials(Request $request): View
{
    return $this->contentIndex($request, ['materi'], 'Materi');
}
```

```php
$contents = LearningContent::query()
    ->whereIn('type', $types)
    ->when($filters['q'] ?? null, fn ($query, $search) => $query->where('title', 'like', "%{$search}%"))
    ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
    ->when(
        ! $isCocurricular && ($filters['academic_year_id'] ?? null),
        fn ($query, $yearId) => $query->where(function ($query) use ($yearId) {
            $query->whereNull('academic_year_id')->orWhere('academic_year_id', $yearId);
        }),
    )
    ->when(
        ! $isCocurricular && ($filters['rombel_id'] ?? null),
        fn ($query, $rombelId) => $query->where(function ($query) use ($rombelId) {
            $query->whereNull('rombel_id')->orWhere('rombel_id', $rombelId);
        }),
    )
    ->when(! $isCocurricular, fn ($query) => $query->with(['academicYear', 'rombel']))
    ->latest()
    ->paginate(12)
    ->withQueryString();
```

---

# Edge Cases

- Parameter `academic_year_id` atau `rombel_id` tidak valid (ID tidak ada di DB): validasi Laravel otomatis menolak dan mengembalikan redirect dengan error validasi.
- Materi tidak memiliki kategori (`category = null`): dropdown kategori otomatis tidak dirender jika tidak ada satupun kategori terisi (`$categories->isNotEmpty()`).
- Hasil pencarian/filter kosong: tampilan menampilkan empty state ramah siswa alih-alih tabel kosong.
- Materi umum (`academic_year_id = null` atau `rombel_id = null`): tetap tampil meskipun siswa memfilter berdasarkan tahun ajaran atau rombel tertentu.

# Testing

- [x] Halaman `/materi` dapat diakses publik tanpa login dan menampilkan form filter pencarian (`PublicPortalTest::test_student_pages_are_public_and_render_without_login`, `test_cocurricular_page_hides_its_filter_controls`)
- [x] Konten materi terpisah dari halaman LKPD dan Soal (`PublicPortalTest::test_task_category_pages_show_only_the_selected_content_type`)
- [x] Tautan pratinjau (`target="_blank" rel="noopener"`) dan tautan unduh tampil untuk berkas PDF dan Office (`PublicPortalTest::test_students_can_preview_pdf_and_office_content_inline_and_still_download_them`)

# Deployment

- [x] `php artisan migrate`
- [x] `npm run build`
- [x] `php artisan optimize:clear`

- **Rollback:** Hapus/kembalikan route `student.materials` dan method `materials()` pada `StudentPortalController`.

# Changelog & Catatan

- 2026-11-29: Pembuatan halaman katalog Materi siswa dengan filter pencarian, kategori, tahun ajaran, dan rombel.
- 2026-12-06: Penambahan tombol "Buka berkas" untuk pratinjau PDF/DOCX/PPTX secara langsung di tab baru.
- 2026-12-07: Verifikasi test suite dan penyusunan tiket engineering docs.

# Definition of Done

- [x] Sesuai acceptance criteria
- [x] Implementasi sudah terintegrasi di codebase
- [x] Testing selesai (`php artisan test --compact` lulus)
- [x] Dokumen ini diperbarui
