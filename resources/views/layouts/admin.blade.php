<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#fffaf5">
        <title>@yield('title', 'Panel Guru') - Bu Irma</title>
        @vite(['resources/css/app.css', 'resources/css/portal.css', 'resources/js/app.js'])
    </head>
    <body class="admin-page">
        @include('layouts.flower-deco')
        <div class="admin-shell">
            <aside class="admin-sidebar" aria-label="Navigasi Panel Guru">
                <a class="brand admin-brand" href="{{ route('admin.dashboard') }}">
                    <img class="brand-logo" src="{{ asset('images/logo-bu-irma.svg') }}" alt="" aria-hidden="true">
                    <span class="brand-copy">
                        <strong>Bu Irma</strong>
                        <small>Panel Guru</small>
                    </span>
                </a>
                <p class="admin-sidebar-label">Pengelolaan</p>
                <nav class="admin-nav">
                    <a href="{{ route('admin.dashboard') }}" @class(['is-active' => request()->routeIs('admin.dashboard')])>Ringkasan</a>
                    <a href="{{ route('admin.content.index', 'materi') }}" @class(['is-active' => request()->routeIs('admin.content.*') && request()->route('type') === 'materi'])>Materi</a>
                    <a href="{{ route('admin.content.index', 'lkpd') }}" @class(['is-active' => request()->routeIs('admin.content.*') && request()->route('type') === 'lkpd'])>LKPD</a>
                    <a href="{{ route('admin.content.index', 'soal') }}" @class(['is-active' => request()->routeIs('admin.content.*') && request()->route('type') === 'soal'])>Soal</a>
                    <a href="{{ route('admin.penilaian.index') }}" @class(['is-active' => request()->routeIs('admin.penilaian.*')])>Penilaian</a>
                    <a href="{{ route('admin.videos.index') }}" @class(['is-active' => request()->routeIs('admin.videos.*')])>Video</a>
                    <a href="{{ route('admin.content.index', 'kokurikuler_materi') }}" @class(['is-active' => request()->routeIs('admin.content.*') && str_starts_with((string) request()->route('type', ''), 'kokurikuler_')])>Kokurikuler</a>
                </nav>
                <p class="admin-sidebar-label">Data kelas</p>
                <nav class="admin-nav">
                    <a href="{{ route('admin.academic-years.index') }}" @class(['is-active' => request()->routeIs('admin.academic-years.*')])>Tahun Ajaran</a>
                    <a href="{{ route('admin.rombel.index') }}" @class(['is-active' => request()->routeIs('admin.rombel.*')])>Rombel</a>
                    <a href="{{ route('admin.recaps.index') }}" @class(['is-active' => request()->routeIs('admin.recaps.*')])>Rekapan Nilai</a>
                </nav>
                <div class="admin-sidebar-bottom">
                    <a href="{{ route('home') }}">Lihat halaman siswa ↗</a>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button class="logout-button" type="submit">Keluar</button>
                    </form>
                </div>
            </aside>

            <div class="admin-main">
                <header class="admin-topbar">
                    <div class="breadcrumbs">
                        <span>Panel Guru</span>
                        <span aria-hidden="true">/</span>
                        <strong>@yield('breadcrumb', trim($__env->yieldContent('title', 'Ringkasan')))</strong>
                    </div>
                    <div class="topbar-profile">
                        <span class="topbar-avatar" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                        <span>{{ auth()->user()->name }}</span>
                    </div>
                </header>
                <main class="admin-content">
                    @if (session('status'))
                        <div class="notice notice--success" role="status">{{ session('status') }}</div>
                    @endif
                    @if (session('import_errors'))
                        <div class="notice notice--error" role="alert">
                            <ul class="notice-list">
                                @foreach (session('import_errors') as $importError)
                                    <li>{{ $importError }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if ($errors->any())
                        <div class="notice notice--error" role="alert">
                            <strong>Periksa kembali data berikut:</strong>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @yield('content')
                </main>
            </div>
        </div>
    </body>
</html>
