# Objective

Menyediakan halaman ringkasan utama Panel Guru (`/admin`) agar Bu Irma dapat langsung memantau tahun ajaran aktif, jumlah total konten pembelajaran, jumlah penilaian, serta 5 aktivitas konten terbaru, lengkap dengan layout navigasi sidebar Panel Guru.
**Referensi:** Laporan Dokumentasi Produk — Section 5.2 Alur Bu Irma & Section 8.2 Halaman Bu Irma

# Acceptance Criteria

- [x] Halaman `/admin` hanya dapat diakses oleh admin yang sudah login (`auth`, `admin`)
- [x] Menampilkan chip indikator tahun ajaran aktif (atau tautan peringatan untuk menambahkan tahun ajaran aktif bila belum ada)
- [x] Menampilkan kartu statistik jumlah total `LearningContent` (`ADMIN_TYPES`) dan jumlah total `Assessment`
- [x] Menampilkan tabel 5 konten pembelajaran terbaru (judul, jenis, kategori/bab, tanggal ditambahkan)
- [x] Layout `layouts/admin.blade.php` menyediakan sidebar navigasi lengkap (Ringkasan, Materi, LKPD, Soal, Penilaian, Video, Kokurikuler, Tahun Ajaran, Rombel, Rekapan Nilai), breadcrumb, profil admin, flash notice, dan tombol logout

**Out of scope:** Grafik Chart.js sebaran nilai, ringkasan statistik jumlah siswa di dashboard

---

# Table

**Table name:** `learning_contents`, `assessments`, `tahun_ajarans` (hanya baca)

**Model:** `App\Models\LearningContent`, `App\Models\Assessment`, `App\Models\AcademicYear`

**Migration:** `2026_11_29_021945_create_academic_years_table.php`, `2026_11_29_021949_create_learning_contents_table.php`, `2026_11_29_021950_create_assessments_table.php`

**Relasi:** Agregasi independen dari 3 model utama

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| learning_contents.type | string(32) | No | - | Disaring menggunakan `LearningContent::ADMIN_TYPES` |
| learning_contents.created_at | timestamp | Yes | null | Pengurutan 5 konten terbaru |
| assessments.id | bigint (PK) | No | auto_increment | Dihitung totalnya untuk kartu statistik |
| tahun_ajarans.is_archived | boolean | No | false | Dicari record `false` terbaru sebagai `$activeYear` |

# Controller & Route

**Controller:** `App\Http\Controllers\Admin\DashboardController@__invoke`

| Method | URL | Route name | Middleware |
| --- | --- | --- | --- |
| GET | `/admin` | `admin.dashboard` | `web`, `auth`, `admin` |

**Validasi:**

- Tidak ada parameter input; seluruh query bersifat read-only.

**Hak akses:** Hanya admin terautentikasi (`auth` + `admin`).

# View (Blade)

**File:** `resources/views/admin/dashboard.blade.php`, `resources/views/layouts/admin.blade.php`

**Komponen:**

- Header sambutan dengan chip tahun ajaran aktif (`.year-chip` / `.year-chip--warning`)
- Grid kartu statistik (`.stat-grid`): kartu "Konten pembelajaran" dan "Penilaian" yang dapat diklik menuju halaman manajemennya
- Tabel "Konten terbaru" (`.admin-table`) menampilkan 5 entri terakhir atau pesan kosong jika belum ada data
- Shell admin (`.admin-shell`) dengan sidebar menu, topbar breadcrumb, avatar inisial nama admin, dan banner notifikasi sukses/error

# Flow

1. Admin login melalui `/admin/login` dan diarahkan ke `/admin`.
2. `Admin\DashboardController::__invoke` menghitung jumlah konten (`ADMIN_TYPES`), jumlah penilaian, mengambil 1 tahun ajaran aktif terbaru, dan mengambil 5 konten terbaru.
3. View `admin.dashboard` dirender di dalam `layouts.admin`.
4. Admin dapat memantau kondisi ringkas sistem atau berpindah langsung ke modul pengelolaan dari kartu statistik maupun sidebar.

# Code

**`routes/web.php`**

```php
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
    });
```

**`app/Http/Controllers/Admin/DashboardController.php`**

```php
public function __invoke(): View
{
    return view('admin.dashboard', [
        'contentCount' => LearningContent::query()
            ->whereIn('type', LearningContent::ADMIN_TYPES)
            ->count(),
        'assessmentCount' => Assessment::query()->count(),
        'activeYear' => AcademicYear::query()->where('is_archived', false)->latest()->first(),
        'latestContents' => LearningContent::query()
            ->whereIn('type', LearningContent::ADMIN_TYPES)
            ->latest()
            ->take(5)
            ->get(),
    ]);
}
```

---

# Edge Cases

- Belum ada tahun ajaran aktif (`$activeYear === null`): chip berubah menjadi tautan peringatan `"Tambahkan tahun ajaran aktif"` menuju `admin.academic-years.create`.
- Database konten masih kosong: tabel konten terbaru menampilkan baris kosong dengan panduan *"Belum ada konten. Mulai dengan menambahkan materi, LKPD, atau soal."*
- Pengunjung belum login mengakses `/admin`: diarahkan ke `/admin/login`.

# Testing

- [x] Guest mengakses `/admin` diarahkan ke halaman login (`AdminWorkflowTest::test_admin_pages_require_a_signed_in_admin`)
- [x] Admin yang login berhasil merender halaman `admin.dashboard` dengan respons `200 OK` (`AdminWorkflowTest::test_admin_dashboard_lists_and_forms_render`)

# Deployment

- [x] `php artisan migrate`
- [x] `npm run build`
- [x] `php artisan optimize:clear`

- **Rollback:** Kembalikan `Admin\DashboardController`, `resources/views/admin/dashboard.blade.php`, dan `resources/views/layouts/admin.blade.php`.

# Changelog & Catatan

- 2026-11-29: Implementasi awal dashboard Panel Guru beserta layout sidebar admin.
- 2026-12-06: Penyesuaian menu sidebar admin (penambahan Video & Kokurikuler, pembersihan menu yang tidak aktif).
- 2026-12-07: Verifikasi test suite dan penyusunan tiket engineering docs.

# Definition of Done

- [x] Sesuai acceptance criteria
- [x] Implementasi sudah terintegrasi di codebase
- [x] Testing selesai (`php artisan test --compact` lulus)
- [x] Dokumen ini diperbarui
