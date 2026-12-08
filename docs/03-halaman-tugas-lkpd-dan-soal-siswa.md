# Objective

Menyediakan halaman hub Tugas (`/tugas`) beserta sub-halaman kategori **LKPD** (`/tugas/lkpd`) dan **Soal** (`/tugas/soal`) untuk siswa, serta mempertahankan redirect dari URL lama (`/lkpd` dan `/soal`) agar tautan lama tetap berfungsi tanpa broken link.
**Referensi:** Laporan Dokumentasi Produk — Section 6.2 LKPD & Section 6.3 Soal

# Acceptance Criteria

- [x] Halaman `/tugas` dapat diakses publik dan menampilkan dua kartu kategori terpisah: **LKPD** dan **Soal**
- [x] Halaman `/tugas/lkpd` hanya menampilkan konten bertipe `lkpd`, dan `/tugas/soal` hanya menampilkan konten bertipe `soal`
- [x] Route lama `/lkpd` otomatis redirect ke `/tugas/lkpd` dan `/soal` otomatis redirect ke `/tugas/soal`
- [x] Parameter `{type}` pada `/tugas/{type}` dibatasi hanya `lkpd` atau `soal` (selain itu mengembalikan `404`)
- [x] Halaman `/tugas/soal` tidak pernah mengekspos file atau nama file `answer_key` (kunci jawaban) ke siswa
- [x] Mendukung pencarian judul dan filter kategori, tahun ajaran, serta rombel

**Out of scope:** Pengumpulan jawaban/upload tugas oleh siswa di website, tampilan kunci jawaban untuk siswa

---

# Table

**Table name:** `learning_contents`, `tahun_ajarans`, `rombels`

**Model:** `App\Models\LearningContent`, `App\Models\AcademicYear`, `App\Models\Rombel`

**Migration:** `2026_11_29_021949_create_learning_contents_table.php`

**Relasi:** `LearningContent belongsTo AcademicYear`, `LearningContent belongsTo Rombel`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint (PK) | No | auto_increment | ID unik konten |
| type | string(32) | No | - | Nilai `'lkpd'` atau `'soal'` |
| title | string(180) | No | - | Judul LKPD atau soal |
| description | text | Yes | null | Deskripsi pengerjaan |
| category | string(120) | Yes | null | Bab/kategori |
| academic_year_id | bigint (FK) | Yes | null | Tahun ajaran terkait (opsional) |
| rombel_id | bigint (FK) | Yes | null | Rombel terkait (opsional) |
| file_path | string(255) | No | - | Berkas utama LKPD/soal |
| original_file_name | string(255) | No | - | Nama file asli |
| answer_key_path | string(255) | Yes | null | Khusus `soal`; **tidak pernah ditampilkan** di portal siswa |
| answer_key_original_file_name | string(255) | Yes | null | Khusus `soal`; **tidak pernah ditampilkan** di portal siswa |

# Controller & Route

**Controller:** `App\Http\Controllers\StudentPortalController@assignments`, `StudentPortalController@assignmentContents`

| Method | URL | Route name | Middleware |
| --- | --- | --- | --- |
| GET | `/tugas` | `student.assignments` | `web` |
| GET | `/tugas/{type}` | `student.assignments.contents` | `web` (`whereIn: lkpd, soal`) |
| GET (redirect) | `/lkpd` | `student.worksheets` | `web` (redirect ke `/tugas/lkpd`) |
| GET (redirect) | `/soal` | `soal.index` | `web` (redirect ke `/tugas/soal`) |

**Validasi:**

- Route constraint `type`: harus `lkpd` atau `soal`
- Query filter (via `contentIndex()`): `q` (`nullable|string|max:100`), `category` (`nullable|string|max:120`), `academic_year_id` (`nullable|integer|exists:tahun_ajarans,id`), `rombel_id` (`nullable|integer|exists:rombels,id`)

**Hak akses:** Publik (tanpa login). Kunci jawaban (`answer_key`) tidak dirender maupun diakses dari route publik.

# View (Blade)

**File:** `resources/views/student/assignments.blade.php`, `resources/views/student/content-index.blade.php`

**Komponen:**

- `student/assignments.blade.php`: 2 kartu kategori `.task-category-grid` (`LKPD` dan `Soal`)
- `student/content-index.blade.php`: tautan "← Kembali ke Tugas", form filter (`.filter-panel`), badge tipe (`LKPD`/`SOAL`), tombol pratinjau & unduh, pagination 12 item per halaman

# Flow

1. Siswa membuka menu **Tugas** (`/tugas`) dari navigasi sidebar atau beranda.
2. Siswa memilih kartu **LKPD** atau **Soal** (atau langsung mengakses `/lkpd` / `/soal` yang otomatis diarahkan ke `/tugas/{type}`).
3. `StudentPortalController@assignmentContents` meneruskan tipe terpilih (`['lkpd']` atau `['soal']`) ke `contentIndex()`.
4. Sistem memfilter konten sesuai tipe serta query pencarian/kategori/tahun ajaran/rombel.
5. Siswa dapat membuka berkas di tab baru atau mengunduh berkas LKPD/soal tanpa melihat kunci jawaban.

# Code

**`routes/web.php`**

```php
Route::redirect('/lkpd', '/tugas/lkpd')->name('student.worksheets');
Route::redirect('/soal', '/tugas/soal')->name('soal.index');
Route::get('/tugas', [StudentPortalController::class, 'assignments'])->name('student.assignments');
Route::get('/tugas/{type}', [StudentPortalController::class, 'assignmentContents'])
    ->whereIn('type', ['lkpd', 'soal'])
    ->name('student.assignments.contents');
```

**`app/Http/Controllers/StudentPortalController.php`**

```php
public function assignments(Request $request): View
{
    return view('student.assignments');
}

public function assignmentContents(Request $request, string $type): View
{
    return $this->contentIndex($request, [$type], $type === 'lkpd' ? 'LKPD' : 'Soal');
}
```

---

# Edge Cases

- Siswa mengakses `/tugas/materi` atau `/tugas/lainnya`: constraint `whereIn('type', ['lkpd', 'soal'])` otomatis mengembalikan `404 Not Found`.
- Konten `soal` yang memiliki kunci jawaban: view siswa tidak menampilkan atribut `answer_key_original_file_name` maupun tautan unduh kunci jawaban.
- Siswa membuka bookmark lama `/lkpd` atau `/soal`: redirect HTTP 302 mengarahkan ke `/tugas/lkpd` atau `/tugas/soal`.

# Testing

- [x] `/lkpd` dan `/soal` redirect ke kategori tugas yang sesuai (`PublicPortalTest::test_lkpd_and_question_routes_redirect_to_their_task_categories`)
- [x] Halaman `/tugas` menampilkan kartu LKPD dan Soal terpisah (`PublicPortalTest::test_tasks_page_has_separate_lkpd_and_question_cards`)
- [x] `/tugas/lkpd` hanya menampilkan LKPD dan `/tugas/soal` hanya menampilkan Soal (`PublicPortalTest::test_task_category_pages_show_only_the_selected_content_type`)
- [x] Halaman `/tugas/soal` tidak mengekspos nama file kunci jawaban (`PublicPortalTest::test_students_can_download_primary_content_without_exposing_its_answer_key`)

# Deployment

- [x] `php artisan migrate`
- [x] `npm run build`
- [x] `php artisan optimize:clear`

- **Rollback:** Kembalikan route `/tugas`, `/lkpd`, `/soal` serta method terkait di `StudentPortalController`.

# Changelog & Catatan

- 2026-11-29: Implementasi awal halaman LKPD dan Soal siswa.
- 2026-12-06: Penggabungan navigasi siswa menjadi menu **Tugas** (`/tugas`) dengan kartu kategori LKPD & Soal serta redirect kompatibilitas untuk `/lkpd` dan `/soal`.
- 2026-12-07: Verifikasi seluruh test suite dan penyusunan tiket engineering docs.

# Definition of Done

- [x] Sesuai acceptance criteria
- [x] Implementasi sudah terintegrasi di codebase
- [x] Testing selesai (`php artisan test --compact` lulus)
- [x] Dokumen ini diperbarui
