# Objective

Menyediakan fitur CRUD Penilaian di Panel Guru (`/admin/penilaian`) agar Bu Irma dapat membuat, mencari, menyaring, mengubah, dan menghapus jadwal Remedial, Asesmen Diagnostik, dan Kuis lengkap dengan tautan Google Form serta rentang waktu buka-tutup.
**Referensi:** Laporan Dokumentasi Produk — Section 4.3 CRUD Data Master & Section 6.4 Penilaian

# Acceptance Criteria

- [x] Admin dapat melihat daftar penilaian dengan pencarian judul (`q`), filter jenis (`remedial`, `diagnostic`, `quiz`), dan pagination 15 item per halaman
- [x] Admin dapat menambahkan penilaian baru dengan jenis, judul, deskripsi opsional, tautan Google Form valid, waktu buka (`opens_at`), dan waktu tutup (`closes_at`)
- [x] Validasi memastikan `closes_at` wajib lebih lambat daripada `opens_at` (`after:opens_at`) dan `google_form_url` berformat URL valid
- [x] Admin dapat mengubah dan menghapus data penilaian yang sudah ada
- [x] Perubahan di Panel Guru langsung tercermin pada halaman `/penilaian` siswa

**Out of scope:** Pembuatan soal kuis langsung di dalam sistem, sinkronisasi skor otomatis dari Google Form

---

# Table

**Table name:** `assessments`

**Model:** `App\Models\Assessment`

**Migration:** `2026_11_29_021950_create_assessments_table.php`

**Relasi:** -

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint (PK) | No | auto_increment | ID unik penilaian |
| type | string(32) | No | - | `remedial`, `diagnostic`, atau `quiz` (terindeks bersama `opens_at`, `closes_at`) |
| title | string(180) | No | - | Judul penilaian |
| description | text | Yes | null | Deskripsi atau instruksi tambahan |
| google_form_url | string(2048) | No | - | Tautan Google Form eksternal |
| opens_at | timestamp | No | - | Jadwal mulai dibuka |
| closes_at | timestamp | No | - | Jadwal ditutup (`> opens_at`) |
| created_at | timestamp | Yes | null | Waktu dibuat |
| updated_at | timestamp | Yes | null | Waktu diperbarui |

# Controller & Route

**Controller:** `App\Http\Controllers\Admin\AssessmentController` (`index`, `create`, `store`, `edit`, `update`, `destroy`)

| Method | URL | Route name | Middleware |
| --- | --- | --- | --- |
| GET | `/admin/penilaian` | `admin.penilaian.index` | `web`, `auth`, `admin` |
| GET | `/admin/penilaian/create` | `admin.penilaian.create` | `web`, `auth`, `admin` |
| POST | `/admin/penilaian` | `admin.penilaian.store` | `web`, `auth`, `admin` |
| GET | `/admin/penilaian/{assessment}/edit` | `admin.penilaian.edit` | `web`, `auth`, `admin` |
| PUT/PATCH | `/admin/penilaian/{assessment}` | `admin.penilaian.update` | `web`, `auth`, `admin` |
| DELETE | `/admin/penilaian/{assessment}` | `admin.penilaian.destroy` | `web`, `auth`, `admin` |

**Validasi:**

- Filter index: `q` (`nullable|string|max:100`), `type` (`nullable|in:remedial,diagnostic,quiz`)
- Store & Update:
  - `type`: `required`, `in:remedial,diagnostic,quiz`
  - `title`: `required`, `string`, `max:180`
  - `description`: `nullable`, `string`, `max:10000`
  - `google_form_url`: `required`, `url`, `max:2048`
  - `opens_at`: `required`, `date`
  - `closes_at`: `required`, `date`, `after:opens_at`

**Hak akses:** Hanya admin terautentikasi (`auth`, `admin`).

# View (Blade)

**File:** `resources/views/admin/assessments/index.blade.php`, `resources/views/admin/assessments/form.blade.php`

**Komponen:**

- `index.blade.php`: form filter pencarian + jenis penilaian, tabel daftar penilaian terurut `latest('opens_at')` dengan status jadwal, tombol Ubah, tombol Hapus (`data-confirm`), dan pagination
- `form.blade.php`: form input jenis (`Assessment::TYPES`), judul, deskripsi, URL Google Form, datetime input `opens_at` & `closes_at`, dan tombol simpan/batal

# Flow

1. Admin membuka menu **Penilaian** (`/admin/penilaian`).
2. Admin dapat mencari/memfilter penilaian atau menekan tombol "+ Tambah penilaian" (`/admin/penilaian/create`).
3. Admin mengisi jenis, judul, deskripsi, tautan Google Form, dan jadwal buka-tutup lalu submit.
4. `AssessmentController@store` memvalidasi seluruh field (termasuk `closes_at > opens_at`), menyimpan ke `assessments`, dan redirect ke `admin.penilaian.index` dengan flash status.
5. Admin dapat mengubah jadwal/tautan lewat `edit`/`update` atau menghapus penilaian lewat `destroy`.

# Code

**`routes/web.php`**

```php
Route::resource('penilaian', AssessmentController::class)
    ->except(['show'])
    ->parameters(['penilaian' => 'assessment']);
```

**`app/Http/Controllers/Admin/AssessmentController.php`**

```php
private function validateAssessment(Request $request): array
{
    return $request->validate([
        'type' => ['required', 'in:remedial,diagnostic,quiz'],
        'title' => ['required', 'string', 'max:180'],
        'description' => ['nullable', 'string', 'max:10000'],
        'google_form_url' => ['required', 'url', 'max:2048'],
        'opens_at' => ['required', 'date'],
        'closes_at' => ['required', 'date', 'after:opens_at'],
    ]);
}
```

---

# Edge Cases

- `closes_at` diisi lebih awal atau sama dengan `opens_at`: ditolak oleh rule `after:opens_at` agar jadwal tidak pernah invalid.
- `google_form_url` bukan URL valid (misalnya teks biasa tanpa skema `https://`): ditolak oleh rule `url`.
- `type` di luar `remedial`, `diagnostic`, `quiz`: ditolak validasi.

# Testing

- [x] Halaman daftar dan form tambah penilaian render `200 OK` untuk admin (`AdminWorkflowTest::test_admin_dashboard_lists_and_forms_render`)
- [x] Jadwal `opens_at`/`closes_at` yang tersimpan mengendalikan ketersediaan penilaian di sisi siswa (`PublicPortalTest::test_assessment_availability_observes_its_open_and_close_schedule`)

# Deployment

- [x] `php artisan migrate`
- [x] `php artisan optimize:clear`

- **Rollback:** Hapus resource route `penilaian`, `Admin\AssessmentController`, dan view `resources/views/admin/assessments/`.

# Changelog & Catatan

- 2026-11-29: Pembuatan modul CRUD Penilaian di Panel Guru.
- 2026-12-07: Verifikasi test suite dan penyusunan tiket engineering docs.

# Definition of Done

- [x] Sesuai acceptance criteria
- [x] Implementasi sudah terintegrasi di codebase
- [x] Testing selesai (`php artisan test --compact` lulus)
- [x] Dokumen ini diperbarui
