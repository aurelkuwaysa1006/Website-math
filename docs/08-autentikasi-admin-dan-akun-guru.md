# Objective

Menyediakan sistem autentikasi khusus Panel Guru (`/admin/login` dan `/admin/logout`), middleware otorisasi `EnsureAdmin` (`admin`), serta perintah Artisan aman `app:create-admin-user` untuk membuat akun admin tunggal tanpa menyimpan kredensial hardcoded di source code.
**Referensi:** Laporan Dokumentasi Produk — Section 4.2 Authentication & Authorization; README.md (Inisialisasi akun admin)

# Acceptance Criteria

- [x] Halaman `/admin/login` menampilkan form login khusus guru dan otomatis mengalihkan admin yang sudah login ke `/admin`
- [x] Login hanya berhasil untuk akun dengan `is_admin = true`; akun biasa (`is_admin = false`) ditolak dengan pesan error generik
- [x] Endpoint `POST /admin/login` dilindungi rate limiting `throttle:5,1` (maksimal 5 percobaan per menit) dan middleware `guest`
- [x] Sesi di-regenerate saat login berhasil dan di-invalidate + token CSRF di-regenerate saat logout (`POST /admin/logout`)
- [x] Seluruh route `/admin/*` dilindungi middleware `auth` dan `admin` (`EnsureAdmin`), mengembalikan `403 Forbidden` jika user bukan admin
- [x] Command `php artisan app:create-admin-user` hanya mengizinkan pembuatan satu akun admin dengan password minimal 12 karakter dan konfirmasi password

**Out of scope:** Registrasi publik, reset password via email, login role siswa

---

# Table

**Table name:** `users`, `sessions`, `password_reset_tokens`

**Model:** `App\Models\User`

**Migration:** `2026_11_29_021941_create_users_table.php`, `2026_11_29_021942_create_sessions_table.php`

**Relasi:** -

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | bigint (PK) | No | auto_increment | ID unik user |
| name | string(255) | No | - | Nama admin (default prompt `'Bu Irma'`) |
| email | string(255) | No | - | Email login unik |
| email_verified_at | timestamp | Yes | null | Timestamp verifikasi email |
| password | string(255) | No | - | Hash bcrypt/argon (cast `hashed`) |
| is_admin | boolean | No | false | Penanda hak akses Panel Guru |
| remember_token | string(100) | Yes | null | Token remember me |
| created_at | timestamp | Yes | null | Waktu dibuat |
| updated_at | timestamp | Yes | null | Waktu diperbarui |

# Controller & Route

**Controller:** `App\Http\Controllers\Auth\AdminLoginController@create`, `store`, `destroy`

**Middleware:** `App\Http\Middleware\EnsureAdmin` (didaftarkan dengan alias `'admin'` di `bootstrap/app.php`)

**Artisan Command:** `App\Console\Commands\CreateAdminUser` (`php artisan app:create-admin-user`)

| Method | URL | Route name | Middleware |
| --- | --- | --- | --- |
| GET | `/admin/login` | `login` | `web` |
| POST | `/admin/login` | `login.store` | `web`, `guest`, `throttle:5,1` |
| POST | `/admin/logout` | `admin.logout` | `web`, `auth`, `admin` |

**Validasi:**

- Login (`AdminLoginController@store`):
  - `email`: `required`, `email`, `max:255`
  - `password`: `required`, `string`
- CLI `app:create-admin-user`:
  - `name`: `required`, `string`, `max:120`
  - `email`: `required`, `email`, `max:255`, `unique:users,email`
  - `password`: `required`, `string`, `min:12` (harus cocok dengan konfirmasi)

**Hak akses:** Hanya user dengan `is_admin === true` yang dapat masuk dan mengakses prefix `/admin`.

# View (Blade)

**File:** `resources/views/auth/admin-login.blade.php`

**Komponen:**

- Kartu login `.auth-card` dengan logo Bu Irma, form `POST /admin/login` (`email`, `password`), pesan flash `session('status')` saat logout, pesan error validasi per field, dan tautan kembali ke beranda siswa
- Tombol "Keluar" pada `resources/views/layouts/admin.blade.php` menggunakan form `POST /admin/logout`

# Flow

1. Administrator menjalankan `php artisan app:create-admin-user` di server untuk membuat akun admin pertama (jika belum ada).
2. Guru membuka `/admin/login` (atau diarahkan otomatis saat membuka `/admin/*` dalam kondisi guest).
3. Guru mengisi email dan kata sandi lalu menekan "Masuk ke Panel Guru".
4. `AdminLoginController@store` memvalidasi input dan menjalankan `Auth::attempt([...$credentials, 'is_admin' => true])`.
5. Jika cocok, sesi di-regenerate dan diarahkan ke URL tujuan (`intended`) atau `admin.dashboard`; jika gagal, dikembalikan ke form dengan pesan error generik.
6. Saat menekan "Keluar", `AdminLoginController@destroy` melakukan logout, invalidasi sesi, regenerasi token CSRF, dan redirect ke `/admin/login`.

# Code

**`routes/web.php`**

```php
Route::get('/admin/login', [AdminLoginController::class, 'create'])->name('login');
Route::post('/admin/login', [AdminLoginController::class, 'store'])
    ->middleware(['guest', 'throttle:5,1'])
    ->name('login.store');
```

**`app/Http/Controllers/Auth/AdminLoginController.php`**

```php
public function store(Request $request): RedirectResponse
{
    $credentials = $request->validate([
        'email' => ['required', 'email', 'max:255'],
        'password' => ['required', 'string'],
    ]);

    if (! Auth::attempt([...$credentials, 'is_admin' => true])) {
        return back()
            ->withErrors(['email' => 'Email atau kata sandi tidak cocok.'])
            ->onlyInput('email');
    }

    $request->session()->regenerate();

    return redirect()->intended(route('admin.dashboard'));
}
```

**`app/Http/Middleware/EnsureAdmin.php`**

```php
public function handle(Request $request, Closure $next): Response
{
    abort_unless($request->user()?->is_admin, Response::HTTP_FORBIDDEN);

    return $next($request);
}
```

---

# Edge Cases

- User dengan `is_admin = false` mencoba login: ditolak dengan pesan `"Email atau kata sandi tidak cocok."` tanpa membocorkan apakah akun ada atau bukan admin.
- Percobaan brute-force login lebih dari 5 kali per menit: ditolak oleh middleware `throttle:5,1` (`429 Too Many Requests`).
- Menjalankan `php artisan app:create-admin-user` ketika sudah ada akun admin di database: ditolak dengan pesan `"Akun admin sudah tersedia."` dan exit code `FAILURE`.
- Admin yang sudah login mengakses `/admin/login`: otomatis diarahkan ke `admin.dashboard`.

# Testing

- [x] Halaman `/admin` dan `/admin/rekapan` mengalihkan guest ke `/admin/login` (`AdminWorkflowTest::test_admin_pages_require_a_signed_in_admin`)
- [x] Admin yang sudah login mengunjungi `/admin/login` diarahkan ke `admin.dashboard` (`AdminWorkflowTest::test_authenticated_admin_visiting_login_is_redirected_to_dashboard`)
- [x] User non-admin tidak dapat login ke Panel Guru dan tetap menjadi guest (`AdminWorkflowTest::test_only_an_admin_account_can_sign_in_to_the_panel`)
- [x] Admin valid berhasil login dan terautentikasi ke dashboard (`AdminWorkflowTest::test_admin_can_sign_in_and_upload_public_learning_content`)

# Deployment

- [x] `php artisan migrate`
- [x] Jalankan `php artisan app:create-admin-user` secara interaktif di server untuk membuat akun Bu Irma
- [x] Pastikan `SESSION_DRIVER=database` dan `APP_KEY` terkonfigurasi di `.env`
- [x] `php artisan optimize:clear`

- **Rollback:** Hapus alias middleware `admin` di `bootstrap/app.php`, route login/logout, `AdminLoginController`, dan `CreateAdminUser`.

# Changelog & Catatan

- 2026-11-29: Pembuatan autentikasi Panel Guru, middleware `EnsureAdmin`, rate limiting `throttle:5,1`, dan command `app:create-admin-user`.
- 2026-12-07: Verifikasi test suite `AdminWorkflowTest` lulus dan penyusunan tiket engineering docs.

# Definition of Done

- [x] Sesuai acceptance criteria
- [x] Implementasi sudah terintegrasi di codebase
- [x] Testing selesai (`php artisan test --compact` lulus)
- [x] Dokumen ini diperbarui
