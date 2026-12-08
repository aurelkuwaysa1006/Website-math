# Objective

Menyediakan halaman Rekapan Nilai per Tahun Ajaran dan Rombel di Panel Guru (`/admin/rekapan`) agar Bu Irma dapat menyimpan, memperbarui, dan membuka tautan Google Sheets rekapan nilai/kompetensi siswa secara terpisah untuk masing-masing rombel.
**Referensi:** Laporan Dokumentasi Produk — Section 6.5 Rekapan Nilai; migrasi `2026_12_06_202438_add_google_sheet_url_to_rombels_table.php`

# Acceptance Criteria

- [x] Halaman `/admin/rekapan` menampilkan daftar seluruh tahun ajaran beserta jumlah rombel (`withCount('rombels')`) dengan pagination 15 item
- [x] Halaman `/admin/rekapan/{academicYear}` menampilkan daftar seluruh rombel pada tahun ajaran tersebut beserta tautan Google Sheets masing-masing
- [x] Admin dapat menambahkan, mengubah, atau mengosongkan `google_sheet_url` untuk setiap rombel melalui editor inline (`PUT /admin/rekapan/{academicYear}/rombel/{rombel}`)
- [x] Sistem memastikan rombel benar-benar milik `academicYear` pada URL (`abort_unless($rombel->academic_year_id === $academicYear->id, 404)`)
- [x] Tautan Google Sheets yang tersimpan dapat langsung dibuka di tab baru (`target="_blank" rel="noopener noreferrer"`)

**Out of scope:** Input angka nilai per siswa di database lokal, export Excel/PDF otomatis dari tabel lokal, tampilan nilai untuk siswa

---

# Table

**Table name:** `tahun_ajarans`, `rombels`

**Model:** `App\Models\AcademicYear`, `App\Models\Rombel`

**Migration:** `2026_12_06_202438_add_google_sheet_url_to_rombels_table.php`

**Relasi:** `AcademicYear hasMany Rombel`, `Rombel belongsTo AcademicYear`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| rombels.id | bigint (PK) | No | auto_increment | ID unik rombel |
| rombels.academic_year_id | bigint (FK) | No | - | Penghubung ke `tahun_ajarans.id`, diverifikasi pada endpoint update |
| rombels.name | string(100) | No | - | Nama rombel yang diurutkan alfabetis (`orderBy('name')`) |
| rombels.google_sheet_url | string(2048) | Yes | null | Tautan Google Sheets rekapan nilai per rombel |

# Controller & Route

**Controller:** `App\Http\Controllers\Admin\RecapController` (`index`, `show`, `update`)

| Method | URL | Route name | Middleware |
| --- | --- | --- | --- |
| GET | `/admin/rekapan` | `admin.recaps.index` | `web`, `auth`, `admin` |
| GET | `/admin/rekapan/{academicYear}` | `admin.recaps.show` | `web`, `auth`, `admin` |
| PUT | `/admin/rekapan/{academicYear}/rombel/{rombel}` | `admin.recaps.update` | `web`, `auth`, `admin` |

**Validasi:**

- `google_sheet_url`: `nullable`, `url`, `max:2048`

**Hak akses:** Hanya admin terautentikasi (`auth`, `admin`). Route ini tidak pernah diekspos ke portal siswa.

# View (Blade)

**File:** `resources/views/admin/recaps/index.blade.php`, `resources/views/admin/recaps/show.blade.php`

**Komponen:**

- `index.blade.php`: daftar tahun ajaran dengan jumlah rombel dan tautan menuju detail rekapan per tahun ajaran
- `show.blade.php`: tabel daftar rombel per tahun ajaran, tautan "Buka rekapan ↗" (atau teks `"Tautan belum ditambahkan"`), dan elemen `<details class="inline-editor">` berisi form `PUT` untuk menambah/mengubah URL Google Sheets langsung di baris rombel

# Flow

1. Admin membuka menu **Rekapan Nilai** (`/admin/rekapan`) di Panel Guru.
2. Admin memilih salah satu tahun ajaran untuk membuka `/admin/rekapan/{academicYear}`.
3. `RecapController@show` menampilkan semua rombel pada tahun ajaran tersebut terurut berdasarkan nama.
4. Admin membuka editor inline `"Tambah / ubah tautan"` pada rombel target, mengisi URL Google Sheets, lalu menekan "Simpan".
5. `RecapController@update` memverifikasi kepemilikan rombel terhadap tahun ajaran, memvalidasi URL, memperbarui `rombels.google_sheet_url`, dan redirect kembali dengan pesan status.

# Code

**`routes/web.php`**

```php
Route::get('/rekapan', [RecapController::class, 'index'])->name('recaps.index');
Route::get('/rekapan/{academicYear}', [RecapController::class, 'show'])
    ->name('recaps.show');
Route::put('/rekapan/{academicYear}/rombel/{rombel}', [RecapController::class, 'update'])
    ->name('recaps.update');
```

**`app/Http/Controllers/Admin/RecapController.php`**

```php
public function update(Request $request, AcademicYear $academicYear, Rombel $rombel): RedirectResponse
{
    abort_unless($rombel->academic_year_id === $academicYear->id, 404);

    $validated = $request->validate([
        'google_sheet_url' => ['nullable', 'url', 'max:2048'],
    ]);

    $rombel->update($validated);

    return to_route('admin.recaps.show', $academicYear)
        ->with('status', 'Tautan rekapan rombel '.$rombel->name.' berhasil diperbarui.');
}
```

---

# Edge Cases

- Permintaan `PUT` menyertakan `{rombel}` yang tidak termasuk dalam `{academicYear}`: ditolak dengan `404 Not Found`.
- URL yang dimasukkan tidak valid (bukan format URL): ditolak validasi dan mengembalikan error.
- Field `google_sheet_url` dikosongkan lalu disimpan: bernilai `null` (tautan dihapus) dan tampilan kembali menunjukkan `"Tautan belum ditambahkan"`.
- Tahun ajaran belum memiliki rombel: tabel menampilkan pesan panduan agar menambahkan rombel terlebih dahulu di menu Rombel.

# Testing

- [x] Guest mengakses `/admin/rekapan` diarahkan ke login (`AdminWorkflowTest::test_admin_pages_require_a_signed_in_admin`)
- [x] Admin dapat melihat daftar tahun ajaran, membuka detail rombel, menyimpan tautan Google Sheets per rombel, dan tautan tersimpan di database serta tampil di halaman (`AdminWorkflowTest::test_admin_manages_recap_links_per_rombel`)

# Deployment

- [x] `php artisan migrate` (menjalankan migrasi `2026_12_06_202438_add_google_sheet_url_to_rombels_table.php`)
- [x] `php artisan optimize:clear`

- **Rollback:** `php artisan migrate:rollback --step=1` dan kembalikan `Admin\RecapController` beserta route `admin.recaps.*`.

# Changelog & Catatan

- 2026-11-29: Versi awal halaman rekapan berbasis tahun ajaran.
- 2026-12-06: Penambahan kolom `google_sheet_url` pada tabel `rombels` dan pembaruan alur rekapan menjadi per rombel dalam tiap tahun ajaran dengan inline editor.
- 2026-12-07: Verifikasi test suite `AdminWorkflowTest` lulus dan penyusunan tiket engineering docs.

# Definition of Done

- [x] Sesuai acceptance criteria
- [x] Implementasi sudah terintegrasi di codebase
- [x] Testing selesai (`php artisan test --compact` lulus)
- [x] Dokumen ini diperbarui
