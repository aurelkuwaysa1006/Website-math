# Objective

Menyediakan halaman daftar Penilaian (`/penilaian`) untuk siswa yang menampilkan jadwal Remedial, Asesmen Diagnostik, dan Kuis beserta tautan Google Form yang hanya aktif selama rentang waktu buka-tutup penilaian berlangsung.
**Referensi:** Laporan Dokumentasi Produk — Section 6.4 Penilaian

# Acceptance Criteria

- [x] Halaman `/penilaian` dapat diakses publik tanpa login
- [x] Siswa dapat menyaring daftar penilaian berdasarkan jenis (`remedial`, `diagnostic`, `quiz`)
- [x] Daftar diurutkan berdasarkan waktu buka (`opens_at` menaik) dan dipaginasi 12 item per halaman dengan mempertahankan query string
- [x] Setiap kartu menampilkan jenis penilaian, judul, deskripsi, jadwal buka (`opens_at`), dan jadwal tutup (`closes_at`)
- [x] Tombol "Mulai penilaian ↗" menuju `google_form_url` hanya aktif ketika `now()` berada di antara `opens_at` dan `closes_at` (`Assessment::isOpen()`)
- [x] Di luar rentang jadwal, tombol berubah menjadi label nonaktif `"Belum dibuka"` atau `"Penilaian ditutup"` tanpa merender link Google Form

**Out of scope:** Pengerjaan soal langsung di dalam sistem (jawaban dikerjakan melalui Google Form), pencatatan nilai otomatis dari Google Form

---

# Table

**Table name:** `assessments`

**Model:** `App\Models\Assessment`

**Migration:** `2026_11_29_021950_create_assessments_table.php`

**Relasi:** Tidak berelasi langsung dengan tabel lain

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint (PK) | No | auto_increment | ID unik penilaian |
| type | string(32) | No | - | Salah satu dari `remedial`, `diagnostic`, `quiz` |
| title | string(180) | No | - | Judul penilaian |
| description | text | Yes | null | Keterangan tambahan penilaian |
| google_form_url | string(2048) | No | - | Tautan Google Form eksternal |
| opens_at | timestamp | No | - | Waktu mulai dibuka (di-cast ke `datetime`) |
| closes_at | timestamp | No | - | Waktu ditutup (di-cast ke `datetime`) |
| created_at | timestamp | Yes | null | Waktu dibuat |
| updated_at | timestamp | Yes | null | Waktu diperbarui |

# Controller & Route

**Controller:** `App\Http\Controllers\StudentPortalController@assessments`

| Method | URL | Route name | Middleware |
| --- | --- | --- | --- |
| GET | `/penilaian` | `student.assessments` | `web` |

**Validasi:**

- `type`: `nullable`, `in:remedial,diagnostic,quiz`

**Hak akses:** Publik (tanpa login).

# View (Blade)

**File:** `resources/views/student/assessments.blade.php`

**Komponen:**

- Form filter jenis penilaian (`.filter-panel--compact`) dengan dropdown `type` (`Semua jenis`, `Remedial`, `Asesmen Diagnostik`, `Kuis`)
- Grid kartu penilaian (`.assessment-grid`) dengan badge jenis, jadwal `opens_at` / `closes_at`, tombol kondisional "Mulai penilaian ↗" (`target="_blank" rel="noopener noreferrer"`) atau status nonaktif
- Pagination Laravel (`$assessments->links()`)

# Flow

1. Siswa membuka URL `/penilaian`.
2. Jika siswa memilih filter jenis penilaian dan menekan "Terapkan filter", request dikirim dengan query `?type=...`.
3. `StudentPortalController@assessments` memvalidasi `type`, mengambil data `Assessment` terurut `opens_at`, dan memaginasi 12 per halaman.
4. Pada setiap kartu, view memanggil `$assessment->isOpen()` untuk mengecek apakah waktu server berada di antara `opens_at` dan `closes_at`.
5. Jika sedang dibuka, tombol mengarah ke Google Form di tab baru; jika belum dibuka atau sudah lewat, tautan disembunyikan dan diganti label status nonaktif.

# Code

**`routes/web.php`**

```php
Route::get('/penilaian', [StudentPortalController::class, 'assessments'])->name('student.assessments');
```

**`app/Models/Assessment.php`**

```php
public function isOpen(): bool
{
    $now = now();

    return $now->greaterThanOrEqualTo($this->opens_at)
        && $now->lessThanOrEqualTo($this->closes_at);
}
```

**`app/Http/Controllers/StudentPortalController.php`**

```php
public function assessments(Request $request): View
{
    $filters = $request->validate([
        'type' => ['nullable', 'in:remedial,diagnostic,quiz'],
    ]);

    $assessments = Assessment::query()
        ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
        ->orderBy('opens_at')
        ->paginate(12)
        ->withQueryString();

    return view('student.assessments', compact('assessments'));
}
```

---

# Edge Cases

- Query `type` diisi nilai selain `remedial`, `diagnostic`, `quiz`: ditolak oleh validasi request.
- Penilaian yang sudah ditutup (`closes_at < now()`): link Google Form tidak dirender di HTML, diganti label `"Penilaian ditutup"`.
- Penilaian yang belum dibuka (`opens_at > now()`): link Google Form tidak dirender di HTML, diganti label `"Belum dibuka"`.
- Perbedaan zona waktu server vs lokal: jadwal dibandingkan dengan `now()` menggunakan `APP_TIMEZONE` aplikasi.

# Testing

- [x] Halaman `/penilaian` dapat dibuka tanpa login (`PublicPortalTest::test_student_pages_are_public_and_render_without_login`)
- [x] Penilaian yang sudah melewati `closes_at` menampilkan `"Penilaian ditutup"` dan tidak menampilkan `"Mulai penilaian"` (`PublicPortalTest::test_assessment_availability_observes_its_open_and_close_schedule`)

# Deployment

- [x] `php artisan migrate`
- [x] Pastikan `APP_TIMEZONE` di `.env` / `config/app.php` sesuai zona waktu sekolah (WIB)
- [x] `php artisan optimize:clear`

- **Rollback:** Hapus route `student.assessments`, method `assessments()`, dan view `resources/views/student/assessments.blade.php`.

# Changelog & Catatan

- 2026-11-29: Pembuatan halaman Penilaian siswa dengan filter jenis dan pengecekan jadwal buka-tutup.
- 2026-12-06: Tautan Penilaian disembunyikan dari sidebar navigasi utama siswa sementara halaman `/penilaian` tetap aktif diakses langsung.
- 2026-12-07: Verifikasi test suite dan penyusunan tiket engineering docs.

# Definition of Done

- [x] Sesuai acceptance criteria
- [x] Implementasi sudah terintegrasi di codebase
- [x] Testing selesai (`php artisan test --compact` lulus)
- [x] Dokumen ini diperbarui
