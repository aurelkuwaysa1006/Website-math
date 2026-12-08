# Objective

Menyediakan modul CRUD terpadu di Panel Guru untuk mengelola seluruh jenis konten pembelajaran (`materi`, `lkpd`, `soal`, `kokurikuler_materi`, `kokurikuler_lkpd`) beserta unggahan berkas privat hingga 50 MB dan pengelolaan kunci jawaban khusus `soal` yang hanya dapat diunduh oleh admin.
**Referensi:** Laporan Dokumentasi Produk — Section 4.3 CRUD Data Master; `Admin\LearningContentController`

# Acceptance Criteria

- [x] Admin dapat melihat daftar, mencari berdasarkan judul (`q`), menambah, mengubah, dan menghapus konten untuk 5 tipe: `materi`, `lkpd`, `soal`, `kokurikuler_materi`, `kokurikuler_lkpd`
- [x] File unggahan dibatasi format `pdf`, `docx`, `pptx` dengan ukuran maksimal 50 MB (`max:51200` KB) dan disimpan secara privat melalui `PrivateFileStore`
- [x] Khusus tipe `soal`, admin dapat mengunggah, mengganti, menghapus (`remove_answer_key`), dan mengunduh berkas kunci jawaban melalui `/admin/kunci-jawaban/{learningContent}`
- [x] Untuk selain tipe `soal`, field `answer_key` dan `remove_answer_key` ditolak (`prohibited`)
- [x] Jika `rombel_id` dipilih, sistem memvalidasi bahwa rombel berasal dari `academic_year_id` yang sama
- [x] Saat file utama diganti atau konten dihapus, file lama di disk `local` dan cache pratinjau (`LearningContentPreviewService::forget`) ikut dibersihkan
- [x] Konten yang sudah terhubung ke tabel `tugas` (`assignments()->exists()`) tidak dapat dihapus

**Out of scope:** Upload banyak file dalam satu konten, versioning/riwayat file unggahan

---

# Table

**Table name:** `learning_contents`, `tahun_ajarans`, `rombels`, `tugas`

**Model:** `App\Models\LearningContent`

**Migration:** `2026_11_29_021949_create_learning_contents_table.php`

**Relasi:** `LearningContent belongsTo AcademicYear`, `LearningContent belongsTo Rombel`, `LearningContent hasMany Assignment`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint (PK) | No | auto_increment | ID unik konten |
| type | string(32) | No | - | `materi`, `lkpd`, `soal`, `kokurikuler_materi`, `kokurikuler_lkpd` |
| title | string(180) | No | - | Judul konten |
| description | text | Yes | null | Deskripsi opsional (maks. 10.000 karakter) |
| category | string(120) | Yes | null | Kategori/bab opsional |
| academic_year_id | bigint (FK) | Yes | null | Relasi ke `tahun_ajarans.id` (`nullOnDelete`) |
| rombel_id | bigint (FK) | Yes | null | Relasi ke `rombels.id` (`nullOnDelete`) |
| file_path | string(255) | No | - | Path file utama di `storage/app/private/learning-content/{type}` |
| original_file_name | string(255) | No | - | Nama file asli (maks. 255 karakter) |
| mime_type | string(150) | No | - | MIME type file utama |
| file_size | unsignedBigInteger | No | - | Ukuran file utama (byte) |
| answer_key_path | string(255) | Yes | null | Path file kunci jawaban di `storage/app/private/answer-keys` (khusus `soal`) |
| answer_key_original_file_name | string(255) | Yes | null | Nama asli file kunci jawaban |

# Controller & Route

**Controller:** `App\Http\Controllers\Admin\LearningContentController` (`index`, `create`, `store`, `edit`, `update`, `destroy`, `answerKey`)

**Service:** `App\Services\PrivateFileStore`, `App\Services\LearningContentPreviewService`

| Method | URL | Route name | Middleware |
| --- | --- | --- | --- |
| GET | `/admin/konten/{type}` | `admin.content.index` | `web`, `auth`, `admin` |
| GET | `/admin/konten/{type}/create` | `admin.content.create` | `web`, `auth`, `admin` |
| POST | `/admin/konten/{type}` | `admin.content.store` | `web`, `auth`, `admin` |
| GET | `/admin/konten/{type}/{content}/edit` | `admin.content.edit` | `web`, `auth`, `admin` |
| PUT | `/admin/konten/{type}/{content}` | `admin.content.update` | `web`, `auth`, `admin` |
| DELETE | `/admin/konten/{type}/{content}` | `admin.content.destroy` | `web`, `auth`, `admin` |
| GET | `/admin/kunci-jawaban/{learningContent}` | `admin.content.answer-key` | `web`, `auth`, `admin` |

**Validasi:**

- `title`: `required`, `string`, `max:180`
- `description`: `nullable`, `string`, `max:10000`
- `category`: `nullable`, `string`, `max:120`
- `academic_year_id`: `nullable`, `integer`, `exists:tahun_ajarans,id`
- `rombel_id`: `nullable`, `integer`, `exists:rombels,id` (harus milik `academic_year_id` yang dipilih)
- `file`: `required` saat create / `nullable` saat update, `file`, `mimes:pdf,docx,pptx`, `max:51200`
- `answer_key`: `nullable`, `file`, `mimes:pdf,docx,pptx`, `max:51200` (jika `type === 'soal'`), selain itu `prohibited`
- `remove_answer_key`: `nullable`, `boolean` (jika `type === 'soal'`), selain itu `prohibited`

**Hak akses:** Hanya admin terautentikasi (`auth`, `admin`). Endpoint unduh kunci jawaban menolak jika `type !== 'soal'` atau `answer_key_path` kosong (`404`).

# View (Blade)

**File:** `resources/views/admin/content/index.blade.php`, `resources/views/admin/content/form.blade.php`

**Komponen:**

- `index.blade.php`: tab/header sesuai tipe (termasuk switcher `Kokurikuler Materi` & `Kokurikuler LKPD`), form pencarian judul, tabel daftar konten (pagination 15 item), tombol unduh kunci jawaban (khusus `soal`), tombol Ubah, dan tombol Hapus dengan konfirmasi `data-confirm`
- `form.blade.php`: form multipart (`enctype="multipart/form-data"`), input judul/deskripsi/kategori, dropdown dinamis tahun ajaran & rombel (`#academic-year-select` & `#rombel-select`), input file utama, serta bagian unggah/hapus kunci jawaban khusus tipe `soal`

# Flow

1. Admin membuka salah satu menu konten (`Materi`, `LKPD`, `Soal`, atau `Kokurikuler`) di sidebar Panel Guru.
2. Admin menekan tombol tambah, mengisi form, dan mengunggah file PDF/DOCX/PPTX (serta opsional kunci jawaban untuk `soal`).
3. `LearningContentController@store` memvalidasi tipe, input, dan kecocokan tahun ajaran dengan rombel, lalu menyimpan berkas melalui `PrivateFileStore` ke disk `local`.
4. Saat `update()`, jika file baru diunggah, record diperbarui, cache pratinjau lama dihapus lewat `previewService->forget()`, dan file lama dihapus dari disk `local`.
5. Saat `destroy()`, sistem mengecek apakah konten dipakai di `assignments()`; jika aman, record, cache pratinjau, file utama, dan file kunci jawaban dihapus bersih.

# Code

**`app/Http/Controllers/Admin/LearningContentController.php`**

```php
public function store(Request $request, string $type): RedirectResponse
{
    $this->ensureAdminType($type);
    $validated = $this->validateContent($request, $type, true);
    $this->validateGroup($validated);

    $fileData = $this->fileStore->store($validated['file'], 'learning-content/'.$type);
    $answerKeyData = isset($validated['answer_key'])
        ? $this->fileStore->store($validated['answer_key'], 'answer-keys')
        : null;

    LearningContent::query()->create([
        'type' => $type,
        'title' => $validated['title'],
        'description' => $validated['description'] ?? null,
        'category' => $validated['category'] ?? null,
        'academic_year_id' => $validated['academic_year_id'] ?? null,
        'rombel_id' => $validated['rombel_id'] ?? null,
        ...$fileData,
        'answer_key_path' => $answerKeyData['file_path'] ?? null,
        'answer_key_original_file_name' => $answerKeyData['original_file_name'] ?? null,
    ]);

    return to_route('admin.content.index', $type)
        ->with('status', $this->typeLabel($type).' berhasil ditambahkan.');
}
```

```php
public function answerKey(LearningContent $learningContent): StreamedResponse
{
    abort_unless($learningContent->type === 'soal' && $learningContent->answer_key_path, 404);

    return $this->fileStore->download(
        $learningContent->answer_key_path,
        $learningContent->answer_key_original_file_name ?? 'kunci-jawaban',
    );
}
```

---

# Edge Cases

- Ukuran file melebihi 50 MB (51.200 KB): ditolak validasi dan tidak ada data masuk database.
- Rombel dipilih tanpa tahun ajaran atau berasal dari tahun ajaran berbeda: `validateGroup()` melempar `ValidationException` pada `rombel_id`.
- Mengakses `/admin/konten/materi/{id_soal}/edit` (mismatch tipe URL vs tipe record): `ensureContentType()` menolak dengan `404`.
- Mencoba menghapus konten yang masih terikat pada `assignments`: ditolak dengan pesan error *"Konten yang sudah dijadikan tugas tidak dapat dihapus."*
- Konfigurasi PHP server (`upload_max_filesize` / `post_max_size`) di bawah 50 MB: file besar akan ditolak sebelum mencapai Laravel.

# Testing

- [x] Halaman index dan create konten render `200 OK` untuk admin (`AdminWorkflowTest::test_admin_dashboard_lists_and_forms_render`)
- [x] Admin dapat mengunggah materi dan file tersimpan di disk `local` (`AdminWorkflowTest::test_admin_can_sign_in_and_upload_public_learning_content`)
- [x] Unggahan lebih dari 50 MB ditolak (`AdminWorkflowTest::test_uploads_over_50_megabytes_are_rejected`)
- [x] Pesan validasi tampil dalam Bahasa Indonesia (`AdminWorkflowTest::test_validation_feedback_is_in_indonesian`)
- [x] Admin dapat mengelola konten `kokurikuler_materi` dan `kokurikuler_lkpd` dan langsung tampil di `/kokurikuler` (`AdminWorkflowTest::test_admin_manages_kokurikuler_contents`)
- [x] Kunci jawaban hanya bisa diunduh oleh admin yang login (`AdminWorkflowTest::test_answer_keys_are_only_downloadable_from_the_admin_area`)

# Deployment

- [x] `php artisan migrate`
- [x] Konfigurasi `php.ini`: `upload_max_filesize=50M` dan `post_max_size=55M`
- [x] Pastikan direktori `storage/app/private` writable
- [x] `php artisan optimize:clear`

- **Rollback:** Kembalikan `Admin\LearningContentController`, route `admin.content.*`, dan view di `resources/views/admin/content/`.

# Changelog & Catatan

- 2026-11-29: Pembuatan CRUD konten pembelajaran (`materi`, `lkpd`, `soal`) dan penyimpanan kunci jawaban privat.
- 2026-12-05: Penambahan tipe `kokurikuler_materi` & `kokurikuler_lkpd`, serta pembersihan otomatis cache pratinjau saat file diperbarui/dihapus.
- 2026-12-07: Verifikasi seluruh test suite dan penyusunan tiket engineering docs.

# Definition of Done

- [x] Sesuai acceptance criteria
- [x] Implementasi sudah terintegrasi di codebase
- [x] Testing selesai (`php artisan test --compact` lulus)
- [x] Dokumen ini diperbarui
