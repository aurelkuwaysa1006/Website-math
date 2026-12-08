# Objective

Menyediakan modul pengelolaan Tahun Ajaran di Panel Guru (`/admin/tahun-ajaran`) agar Bu Irma dapat menambah, mengubah, dan mengarsipkan tahun ajaran dengan aman tanpa menghapus data rombel maupun konten historis, serta otomatis mengarsipkan tahun ajaran aktif sebelumnya saat tahun ajaran baru dibuat.
**Referensi:** Laporan Dokumentasi Produk — Section 4.3 CRUD Data Master & Section 7 Related & Impacted Feature

# Acceptance Criteria

- [x] Admin dapat melihat daftar tahun ajaran beserta jumlah rombel (`withCount('rombels')`) dan status aktif/arsip (pagination 15 item)
- [x] Menambah tahun ajaran baru dalam `DB::transaction()` secara otomatis mengubah seluruh tahun ajaran aktif sebelumnya menjadi `is_archived = true`
- [x] Nama tahun ajaran wajib unik (maksimal 20 karakter, misalnya `2026/2027`)
- [x] Admin dapat mengubah data tahun ajaran yang sudah ada
- [x] Admin dapat mengarsipkan tahun ajaran melalui `PATCH /admin/tahun-ajaran/{academicYear}/arsip` tanpa menghapus data terkait (route `destroy` sengaja dinonaktifkan)

**Out of scope:** Penghapusan permanen tahun ajaran, pengaktifan ulang (unarchive) tahun ajaran yang sudah diarsipkan lewat UI

---

# Table

**Table name:** `tahun_ajarans`

**Model:** `App\Models\AcademicYear` (`protected $table = 'tahun_ajarans'`)

**Migration:** `2026_11_29_021945_create_academic_years_table.php`

**Relasi:** `AcademicYear hasMany Rombel`, `hasMany StudentEnrollment`, `hasMany LearningContent`, `hasMany Assignment`, `hasMany TeacherDocument`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint (PK) | No | auto_increment | ID unik tahun ajaran |
| name | string(20) | No | - | Nama tahun ajaran unik (mis. `2026/2027`) |
| google_sheet_url | string(2048) | Yes | null | Kolom tautan spreadsheet tingkat tahun ajaran (opsional/legacy; saat ini rekapan utama per rombel) |
| is_archived | boolean | No | false | Status arsip (`false` = aktif, `true` = diarsipkan) |
| created_at | timestamp | Yes | null | Waktu dibuat |
| updated_at | timestamp | Yes | null | Waktu diperbarui |

# Controller & Route

**Controller:** `App\Http\Controllers\Admin\AcademicYearController` (`index`, `create`, `store`, `edit`, `update`, `archive`)

| Method | URL | Route name | Middleware |
| --- | --- | --- | --- |
| GET | `/admin/tahun-ajaran` | `admin.academic-years.index` | `web`, `auth`, `admin` |
| GET | `/admin/tahun-ajaran/create` | `admin.academic-years.create` | `web`, `auth`, `admin` |
| POST | `/admin/tahun-ajaran` | `admin.academic-years.store` | `web`, `auth`, `admin` |
| GET | `/admin/tahun-ajaran/{academicYear}/edit` | `admin.academic-years.edit` | `web`, `auth`, `admin` |
| PUT/PATCH | `/admin/tahun-ajaran/{academicYear}` | `admin.academic-years.update` | `web`, `auth`, `admin` |
| PATCH | `/admin/tahun-ajaran/{academicYear}/arsip` | `admin.academic-years.archive` | `web`, `auth`, `admin` |

**Validasi:**

- `name`: `required`, `string`, `max:20`, `unique:tahun_ajarans,name` (mengecualikan ID sendiri saat update)
- `google_sheet_url`: `nullable`, `url`, `max:2048`

**Hak akses:** Hanya admin terautentikasi (`auth`, `admin`).

# View (Blade)

**File:** `resources/views/admin/academic-years/index.blade.php`, `resources/views/admin/academic-years/form.blade.php`

**Komponen:**

- `index.blade.php`: tabel daftar tahun ajaran terurut status arsip & nama menurun, jumlah rombel, tombol Ubah, dan tombol Arsipkan (`PATCH`) dengan konfirmasi
- `form.blade.php`: form input nama tahun ajaran dan tombol simpan/batal

# Flow

1. Admin membuka menu **Tahun Ajaran** (`/admin/tahun-ajaran`).
2. Admin menekan tombol tambah (`/admin/tahun-ajaran/create`), mengisi nama tahun ajaran baru (mis. `2026/2027`), lalu submit.
3. `AcademicYearController@store` memvalidasi keunikan nama, lalu dalam `DB::transaction()` menandai semua tahun ajaran aktif sebelumnya `is_archived = true` dan menyimpan tahun ajaran baru (`is_archived = false`).
4. Admin dapat mengubah nama lewat `edit`/`update` atau mengarsipkan tahun ajaran secara manual melalui `PATCH /admin/tahun-ajaran/{academicYear}/arsip`.

# Code

**`routes/web.php`**

```php
Route::resource('tahun-ajaran', AcademicYearController::class)
    ->except(['show', 'destroy'])
    ->parameters(['tahun-ajaran' => 'academicYear'])
    ->names('academic-years');
Route::patch('/tahun-ajaran/{academicYear}/arsip', [AcademicYearController::class, 'archive'])
    ->name('academic-years.archive');
```

**`app/Http/Controllers/Admin/AcademicYearController.php`**

```php
public function store(Request $request): RedirectResponse
{
    $validated = $request->validate([
        'name' => ['required', 'string', 'max:20', 'unique:tahun_ajarans,name'],
        'google_sheet_url' => ['nullable', 'url', 'max:2048'],
    ]);

    DB::transaction(function () use ($validated): void {
        AcademicYear::query()->where('is_archived', false)->update(['is_archived' => true]);
        AcademicYear::query()->create($validated);
    });

    return to_route('admin.academic-years.index')->with('status', 'Tahun ajaran berhasil ditambahkan.');
}
```

---

# Edge Cases

- Nama tahun ajaran duplikat: ditolak oleh aturan `unique:tahun_ajarans,name` dan transaksi tidak dijalankan.
- Kegagalan saat membuat tahun ajaran baru setelah mengarsipkan tahun lama: dibungkus `DB::transaction()` sehingga tahun ajaran aktif sebelumnya otomatis di-rollback.
- Atribut `google_sheet_url` tidak tercantum di `#[Fillable(['name', 'is_archived'])]` pada `App\Models\AcademicYear` karena pengelolaan tautan rekapan dipindahkan ke level rombel (`rombels.google_sheet_url`).
- Penghapusan permanen tidak tersedia (`except(['show', 'destroy'])`) agar integritas data historis tetap terjaga.

# Testing

- [x] Halaman index dan create tahun ajaran render `200 OK` untuk admin (`AdminWorkflowTest::test_admin_dashboard_lists_and_forms_render`)
- [x] Membuat tahun ajaran baru otomatis mengarsipkan tahun ajaran aktif sebelumnya dan menampilkan satu flash notice (`AdminWorkflowTest::test_creating_a_new_academic_year_archives_the_previous_active_year`)

# Deployment

- [x] `php artisan migrate`
- [x] `php artisan optimize:clear`

- **Rollback:** Kembalikan `Admin\AcademicYearController`, route `admin.academic-years.*`, dan view `resources/views/admin/academic-years/`.

# Changelog & Catatan

- 2026-11-29: Pembuatan modul CRUD & pengarsipan Tahun Ajaran dengan auto-archive dalam transaksi database.
- 2026-12-06: Peralihan tautan rekapan Google Sheets dari tingkat tahun ajaran ke tingkat rombel (`RecapController`).
- 2026-12-07: Verifikasi test suite dan penyusunan tiket engineering docs.

# Definition of Done

- [x] Sesuai acceptance criteria
- [x] Implementasi sudah terintegrasi di codebase
- [x] Testing selesai (`php artisan test --compact` lulus)
- [x] Dokumen ini diperbarui
