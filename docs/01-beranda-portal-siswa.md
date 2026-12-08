# Objective

Menyediakan halaman beranda portal siswa yang dapat diakses tanpa login sebagai pintu masuk utama ke Materi, Tugas, Video, Kokurikuler, dan sorotan 3 materi terbaru, supaya siswa dapat langsung menemukan kebutuhan belajar matematika dari Bu Irma secara cepat dan ramah pengguna.
**Referensi:** Laporan Dokumentasi Produk — Tahap Perancangan (Section 5.1 Alur Siswa & Section 8.2 Struktur Halaman Siswa)

# Acceptance Criteria

- [x] Halaman beranda (`/`) dapat dibuka publik tanpa perlu login
- [x] Menampilkan hero carousel 3 slide interaktif dengan tombol navigasi sebelumnya/berikutnya, indikator slide, dan autoplay yang berhenti saat hover/fokus
- [x] Menampilkan kartu pintasan ruang belajar menuju Materi, Tugas, dan Video
- [x] Menampilkan maksimal 3 konten `materi` terbaru lengkap dengan tombol "Buka berkas" (pratinjau inline) dan "Unduh berkas"
- [x] Navigasi sidebar siswa responsif (memiliki tombol menu toggle di layar kecil) dan menyediakan satu tautan menuju login Panel Guru (`/admin/login`)

**Out of scope:** Login siswa di beranda, tampilan jadwal penilaian di beranda, video YouTube pengantar interaktif

---

# Table

**Table name:** `learning_contents` (hanya baca, tidak ada perubahan skema)

**Model:** `App\Models\LearningContent`

**Migration:** `2026_11_29_021949_create_learning_contents_table.php`

**Relasi:** `LearningContent belongsTo AcademicYear`, `LearningContent belongsTo Rombel`, `LearningContent hasMany Assignment`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint (PK) | No | auto_increment | ID unik konten |
| type | string(32) | No | - | Disaring hanya `materi` pada beranda |
| title | string(180) | No | - | Judul materi yang ditampilkan pada kartu |
| description | text | Yes | null | Deskripsi singkat materi (fallback teks default jika kosong) |
| file_path | string(255) | No | - | Path berkas privat di disk `local` |
| original_file_name | string(255) | No | - | Nama file asli untuk cek ekstensi pratinjau |
| mime_type | string(150) | No | - | MIME type untuk validasi dukungan pratinjau |
| created_at | timestamp | Yes | null | Digunakan untuk mengurutkan 3 materi terbaru (`latest()`) |

# Controller & Route

**Controller:** `App\Http\Controllers\StudentPortalController@home`

| Method | URL | Route name | Middleware |
| --- | --- | --- | --- |
| GET | `/` | `home` | `web` |

**Validasi:**

- Tidak ada input form atau query parameter yang divalidasi pada endpoint beranda.

**Hak akses:** Publik (guest dan user terautentikasi dapat mengakses tanpa login).

# View (Blade)

**File:** `resources/views/student/home.blade.php`, `resources/views/layouts/student.blade.php`, `resources/views/layouts/flower-deco.blade.php`

**Komponen:**

- Sidebar navigasi siswa (`Beranda`, `Materi`, `Tugas`, `Video`, `Kokurikuler`, `Panel Guru`) dengan tombol hamburger responsif (`.student-menu-toggle`)
- Hero carousel 3 slide (`data-hero-carousel`, `data-hero-slide`, `data-hero-previous`, `data-hero-next`, `data-hero-index`) yang dikendalikan oleh `resources/js/app.js`
- Grid kartu ruang belajar (`Materi`, `Tugas`, `Video`)
- Grid 3 materi terbaru (`resource-grid`) yang hanya dirender jika `$featuredContent->isNotEmpty()`

# Flow

1. Siswa membuka URL `/` tanpa melakukan login.
2. `StudentPortalController@home` mengambil maksimal 3 data `LearningContent` bertipe `materi` terbaru berdasarkan `created_at` menurun.
3. View `student.home` dirender di dalam `layouts.student` dengan hero carousel 3 slide dan pintasan fitur.
4. `resources/js/app.js` menginisialisasi autoplay carousel tiap 6 detik (menghormati `prefers-reduced-motion`) dan toggle menu mobile.
5. Jika terdapat materi terbaru, siswa dapat langsung menekan "Buka berkas" atau "Unduh berkas" dari kartu materi.

# Code

**`routes/web.php`**

```php
Route::get('/', [StudentPortalController::class, 'home'])->name('home');
```

**`app/Http/Controllers/StudentPortalController.php`**

```php
public function home(): View
{
    $featuredContent = LearningContent::query()
        ->where('type', 'materi')
        ->latest()
        ->take(3)
        ->get();

    return view('student.home', [
        'featuredContent' => $featuredContent,
    ]);
}
```

**`resources/views/student/home.blade.php`**

```blade
@if ($featuredContent->isNotEmpty())
    <section class="portal-section">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Baru ditambahkan</p>
                <h2>Materi terbaru</h2>
            </div>
        </div>
        <div class="resource-grid">
            @foreach ($featuredContent as $content)
                <article class="resource-card">
                    <span class="content-badge">{{ strtoupper($content->type) }}</span>
                    <h3>{{ $content->title }}</h3>
                    <p>{{ $content->description ?: 'Berkas pembelajaran dari Bu Irma.' }}</p>
                    <div class="resource-card-actions">
                        @if ($content->supportsPreview())
                            <a class="button button--primary" href="{{ route('student.files.preview', $content) }}" target="_blank" rel="noopener">
                                Buka berkas <span aria-hidden="true">↗</span>
                            </a>
                        @endif
                        <a class="button button--soft" href="{{ route('student.files.show', $content) }}">
                            Unduh berkas <span aria-hidden="true">↓</span>
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endif
```

---

# Edge Cases

- Belum ada data `materi` di database: bagian "Materi terbaru" otomatis disembunyikan sehingga halaman tetap rapi tanpa area kosong.
- Deskripsi materi bernilai `null`: tampilan otomatis memakai teks fallback `"Berkas pembelajaran dari Bu Irma."`.
- Pengguna mengaktifkan `prefers-reduced-motion`: autoplay carousel otomatis dalam kondisi jeda agar nyaman secara aksesibilitas.
- Berkas materi dengan ekstensi/MIME yang tidak didukung pratinjau: tombol "Buka berkas" disembunyikan dan hanya tombol "Unduh berkas" yang ditampilkan.

# Testing

- [x] Halaman `/` merespons `200 OK` tanpa login (`PublicPortalTest::test_student_pages_are_public_and_render_without_login`)
- [x] Hero carousel 3 slide, tombol menu mobile, dan tautan tunggal ke `/admin/login` tampil sesuai ketentuan
- [x] Menu navigasi siswa menampilkan `Tugas` tanpa memecah `LKPD`/`Soal` atau memunculkan `Penilaian` di sidebar
- [x] Kartu materi terbaru pada beranda menampilkan tautan pratinjau dan unduh berkas (`PublicPortalTest::test_students_can_preview_pdf_and_office_content_inline_and_still_download_them`)
- [x] Beranda mengarahkan siswa ke bagian belajar nyata (`SoalDesignPageTest::test_home_page_guides_students_to_real_learning_sections`)

# Deployment

- [x] `php artisan migrate`
- [x] `npm run build` agar aset Vite (`app.css`, `portal.css`, `app.js`) tersedia di `public/build`
- [x] `php artisan optimize:clear`

- **Rollback:** Kembalikan `StudentPortalController@home`, `resources/views/student/home.blade.php`, dan `resources/views/layouts/student.blade.php` ke revisi sebelumnya lalu jalankan `npm run build`.

# Changelog & Catatan

- 2026-11-29: Implementasi awal beranda portal siswa dengan tema pastel, navigasi sidebar publik, dan tampilan materi terbaru.
- 2026-12-06: Penambahan hero carousel 3 slide interaktif, integrasi kartu pintasan Video, dan pembaruan navigasi siswa agar ringkas.
- 2026-12-07: Verifikasi seluruh pengujian PHPUnit (`PublicPortalTest` & `SoalDesignPageTest`) lulus dan dokumentasi diselaraskan dengan implementasi aktual.

# Definition of Done

- [x] Sesuai acceptance criteria
- [x] Implementasi sudah terintegrasi di codebase (`routes/web.php`, `StudentPortalController`, Blade & JS)
- [x] Testing selesai (`php artisan test --compact` lulus)
- [x] Dokumen ini diperbarui
