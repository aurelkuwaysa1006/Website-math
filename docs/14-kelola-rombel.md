# Objective

Menyediakan modul CRUD Rombongan Belajar (Rombel) di Panel Guru (`/admin/rombel`) agar Bu Irma dapat mengelompokkan kelas per tahun ajaran aktif, menjaga keunikan nama rombel dalam satu tahun ajaran, dan melindungi konten pembelajaran saat rombel dihapus.
**Referensi:** Laporan Dokumentasi Produk — Section 4.3 CRUD Data Master & Section 7 Related & Impacted Feature

# Acceptance Criteria

- [x] Admin dapat melihat daftar rombel beserta tahun ajaran terkait dan jumlah siswa terdaftar (`withCount('enrollments')`), dipaginasi 15 item
- [x] Admin dapat menambah dan mengubah rombel hanya pada tahun ajaran yang masih aktif (`is_archived = false`)
- [x] Nama rombel wajib unik dalam satu `academic_year_id` (nama sama diperbolehkan di tahun ajaran berbeda)
- [x] Rombel yang masih digunakan oleh `learning_contents` atau `tugas` (`assignments`) tidak dapat dihapus dan menampilkan pesan error yang jelas
- [x] Rombel yang tidak memiliki konten/tugas namun masih memiliki `student_enrollments` dapat dihapus, dan seluruh `enrollments` terkait ikut dihapus bersih di dalam `DB::transaction()`

**Out of scope:** Duplikasi otomatis daftar rombel dari tahun ajaran lama ke tahun ajaran baru

---

# Table

**Table name:** `rombels`, `tahun_ajarans`, `student_enrollments`

**Model:** `App\Models\Rombel`

**Migration:** `2026_11_29_021946_create_rombels_table.php`, `2026_12_06_202438_add_google_sheet_url_to_rombels_table.php`

**Relasi:** `Rombel belongsTo AcademicYear`, `Rombel hasMany StudentEnrollment`, `Rombel hasMany LearningContent`, `Rombel hasMany Assignment`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint (PK) | No | auto_increment | ID unik rombel |
| academic_year_id | bigint (FK) | No | - | Relasi ke `tahun_ajarans.id` (`restrictOnDelete`) |
| name | string(100) | No | - | Nama rombel (unik bersama `academic_year_id`) |
| google_sheet_url | string(2048) | Yes | null | Tautan Google Sheets rekapan nilai rombel (dikelola via `RecapController`) |
| created_at | timestamp | Yes | null | Waktu dibuat |
| updated_at | timestamp | Yes | null | Waktu diperbarui |

# Controller & Route

**Controller:** `App\Http\Controllers\Admin\RombelController` (`index`, `create`, `store`, `edit`, `update`, `destroy`)

| Method | URL | Route name | Middleware |
| --- | --- | --- | --- |
| GET | `/admin/rombel` | `admin.rombel.index` | `web`, `auth`, `admin` |
| GET | `/admin/rombel/create` | `admin.rombel.create` | `web`, `auth`, `admin` |
| POST | `/admin/rombel` | `admin.rombel.store` | `web`, `auth`, `admin` |
| GET | `/admin/rombel/{rombel}/edit` | `admin.rombel.edit` | `web`, `auth`, `admin` |
| PUT/PATCH | `/admin/rombel/{rombel}` | `admin.rombel.update` | `web`, `auth`, `admin` |
| DELETE | `/admin/rombel/{rombel}` | `admin.rombel.destroy` | `web`, `auth`, `admin` |

**Validasi:**

- `academic_year_id`: `required`, `integer`, `exists:tahun_ajarans,id` + pengecekan `ensureActiveYear()` (`is_archived = false`)
- `name`: `required`, `string`, `max:100`, `unique:rombels,name,{id},id,academic_year_id,{academic_year_id}`

**Hak akses:** Hanya admin terautentikasi (`auth`, `admin`).

# View (Blade)

**File:** `resources/views/admin/rombels/index.blade.php`, `resources/views/admin/rombels/form.blade.php`

**Komponen:**

- `index.blade.php`: tabel daftar rombel terurut `academic_year_id` menurun lalu nama menaik, tombol Ubah, tombol Hapus (`data-confirm`), pagination
- `form.blade.php`: dropdown pilih tahun ajaran aktif (pada mode edit ikut menampilkan arsip agar nilai eksisting tetap terlihat), input nama rombel, tombol simpan/batal

# Flow

1. Admin membuka menu **Rombel** (`/admin/rombel`).
2. Admin menekan tambah rombel (`/admin/rombel/create`), memilih tahun ajaran aktif, mengisi nama rombel (mis. `PPLG XI-4`), lalu submit.
3. `RombelController@store` memvalidasi input, memeriksa tahun ajaran belum diarsipkan lewat `ensureActiveYear()`, lalu menyimpan data ke tabel `rombels`.
4. Saat admin menghapus rombel, `RombelController@destroy` memeriksa apakah masih ada `assignments()` atau `learningContents()`.
5. Jika tidak dipakai konten/tugas, sistem menghapus `enrollments()` terkait dan record `rombel` dalam satu `DB::transaction()`.

# Code

**`routes/web.php`**

```php
Route::resource('rombel', RombelController::class)
    ->except(['show'])
    ->parameters(['rombel' => 'rombel']);
```

**`app/Http/Controllers/Admin/RombelController.php`**

```php
public function destroy(Rombel $rombel): RedirectResponse
{
    if ($rombel->assignments()->exists() || $rombel->learningContents()->exists()) {
        return back()->withErrors([
            'rombel' => 'Rombel masih dipakai materi, LKPD, soal, atau tugas. Pindahkan atau hapus kontennya terlebih dahulu.',
        ]);
    }

    DB::transaction(function () use ($rombel): void {
        $rombel->enrollments()->delete();
        $rombel->delete();
    });

    return to_route('admin.rombel.index')->with('status', 'Rombel berhasil dihapus.');
}
```

---

# Edge Cases

- Admin mencoba membuat atau memindahkan rombel ke tahun ajaran yang sudah diarsipkan: `ensureActiveYear()` melempar `ValidationException` pada `academic_year_id`.
- Admin mencoba menghapus rombel yang masih direferensikan oleh materi/LKPD/soal/tugas: penghapusan diblokir dan mengembalikan pesan error pada key `rombel`.
- Rombel memiliki `student_enrollments` (dengan constraint FK `restrictOnDelete` di database): controller menghapus `enrollments()` terlebih dahulu di dalam `DB::transaction()` sebelum menghapus rombel agar tidak terjadi FK constraint error.

# Testing

- [x] Halaman index dan create rombel render `200 OK` untuk admin (`AdminWorkflowTest::test_admin_dashboard_lists_and_forms_render`)
- [x] Admin dapat menghapus rombel yang masih memiliki siswa terdaftar dan `student_enrollments` terkait ikut terhapus (`AdminWorkflowTest::test_admin_can_delete_a_rombel_that_has_students`)
- [x] Penghapusan rombel diblokir selama masih memiliki konten pembelajaran terkait (`AdminWorkflowTest::test_rombel_deletion_is_blocked_while_it_still_has_contents`)

# Deployment

- [x] `php artisan migrate`
- [x] `php artisan optimize:clear`

- **Rollback:** Kembalikan `Admin\RombelController`, route `admin.rombel.*`, dan view `resources/views/admin/rombels/`.

# Changelog & Catatan

- 2026-11-29: Pembuatan modul CRUD Rombel dengan guard tahun ajaran aktif dan keunikan per tahun ajaran.
- 2026-12-06: Penambahan kolom `google_sheet_url` pada tabel `rombels` serta transaksi pembersihan `enrollments` saat penghapusan rombel yang aman.
- 2026-12-07: Verifikasi test suite `AdminWorkflowTest` lulus dan penyusunan tiket engineering docs.

# Definition of Done

- [x] Sesuai acceptance criteria
- [x] Implementasi sudah terintegrasi di codebase
- [x] Testing selesai (`php artisan test --compact` lulus)
- [x] Dokumen ini diperbarui
