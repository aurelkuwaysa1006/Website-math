<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Masuk Panel Guru - Belajar Matematika</title>
        @vite(['resources/css/app.css', 'resources/css/portal.css', 'resources/js/app.js'])
    </head>
    <body class="auth-page">
        <main class="auth-card">
            <a class="brand auth-brand" href="{{ route('home') }}">
                <img class="brand-logo" src="{{ asset('images/logo-bu-irma.svg') }}" alt="" aria-hidden="true">
                <span class="brand-copy">
                    <strong>Bu Irma</strong>
                    <small>Panel Guru</small>
                </span>
            </a>
            <p class="eyebrow">Area khusus guru</p>
            <h1>Selamat datang kembali</h1>
            <p class="auth-description">Masuk untuk mengelola materi dan kegiatan belajar siswa.</p>

            @if (session('status'))
                <div class="notice notice--success" role="status">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="stack-form">
                @csrf
                <label>
                    <span>Email</span>
                    <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                    @error('email')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </label>
                <label>
                    <span>Kata sandi</span>
                    <input type="password" name="password" autocomplete="current-password" required>
                    @error('password')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </label>
                <button class="button button--primary button--wide" type="submit">Masuk ke Panel Guru</button>
            </form>

            <a class="back-link" href="{{ route('home') }}">Kembali ke halaman siswa</a>
        </main>
    </body>
</html>
