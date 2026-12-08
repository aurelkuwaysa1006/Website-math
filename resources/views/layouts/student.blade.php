<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#fffaf5">
        <title>@yield('title', 'Belajar Matematika Bersama Bu Irma')</title>
        @vite(['resources/css/app.css', 'resources/css/portal.css', 'resources/js/app.js'])
    </head>
    <body class="student-page">
        @include('layouts.flower-deco')
        <div class="student-layout">
            <aside class="student-sidebar" aria-label="Navigasi siswa">
                <a class="brand" href="{{ route('home') }}">
                    <img class="brand-logo" src="{{ asset('images/logo-bu-irma.svg') }}" alt="" aria-hidden="true">
                    <span class="brand-copy">
                        <strong>Belajar Matematika</strong>
                        <small>Bersama Bu Irma</small>
                    </span>
                </a>
                <button class="student-menu-toggle" type="button" aria-controls="student-nav" aria-expanded="false" aria-label="Buka navigasi siswa">
                    <span class="student-menu-icon" aria-hidden="true"><span></span><span></span><span></span></span>
                </button>
                <nav class="student-nav" aria-label="Navigasi siswa" id="student-nav">
                    <a href="{{ route('home') }}" @class(['is-active' => request()->routeIs('home')])>Beranda</a>
                    <a href="{{ route('student.materials') }}" @class(['is-active' => request()->routeIs('student.materials')])>Materi</a>
                    <a href="{{ route('student.assignments') }}" @class(['is-active' => request()->routeIs('student.assignments')])>Tugas</a>
                    <a href="{{ route('student.assessments') }}" @class(['is-active' => request()->routeIs('student.assessments')])>Penilaian</a>
                    <a href="{{ route('student.videos') }}" @class(['is-active' => request()->routeIs('student.videos*')])>Video</a>
                    <a href="{{ route('student.cocurricular') }}" @class(['is-active' => request()->routeIs('student.cocurricular')])>Kokurikuler</a>
                    <a class="header-login" href="{{ route('login') }}">Panel Guru <span aria-hidden="true">↗</span></a>
                </nav>
            </aside>

            <div class="student-content">
                <main class="student-main">
                    @yield('content')
                </main>

                <footer class="student-footer">
                    <span>Belajar Matematika Bersama Bu Irma</span>
                    <span>SMK Wikrama Bogor</span>
                </footer>
            </div>
        </div>
    </body>
</html>
