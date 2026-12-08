<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#fffaf5">
        <title>Kelola Soal - Panel Guru</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <div class="teacher-shell">
            <aside class="sidebar" aria-label="Navigasi Panel Guru">
                <a class="brand" href="/" aria-label="Bu Irma, Panel Guru">
                    <img class="brand-logo" src="{{ asset('images/logo-bu-irma.svg') }}" alt="" aria-hidden="true">
                    <span class="brand-copy">
                        <strong>Bu Irma</strong>
                        <small>Panel Guru</small>
                    </span>
                </a>

                <div class="sidebar-welcome">
                    <span class="avatar" aria-hidden="true">IR</span>
                    <span>
                        <small>Selamat datang,</small>
                        <strong>Bu Irma</strong>
                    </span>
                </div>

                <nav class="sidebar-nav">
                    <p class="nav-caption">Konten pembelajaran</p>
                    <span class="nav-item nav-item--static" aria-disabled="true">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg>
                        <span>Dashboard</span>
                    </span>
                    <span class="nav-item nav-item--static" aria-disabled="true">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21z"/><path d="M4 5.5v13A2.5 2.5 0 0 1 6.5 16H20"/></svg>
                        <span>Materi</span>
                    </span>
                    <span class="nav-item nav-item--static" aria-disabled="true">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M14 3v6h6M9 14h6m-6 4h6"/></svg>
                        <span>LKPD</span>
                    </span>
                    <a class="nav-item nav-item--active" href="/" aria-current="page">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M14 3v6h6M9 14h6m-6 4h4"/></svg>
                        <span>Soal</span>
                        <span class="nav-current-dot" aria-hidden="true"></span>
                    </a>
                    <span class="nav-item nav-item--static" aria-disabled="true">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3h8l4 4v14H4V7z"/><path d="M8 3v5h8V3m-8 9h8m-8 4h5"/></svg>
                        <span>Penilaian</span>
                    </span>

                    <p class="nav-caption nav-caption--spaced">Data kelas</p>
                    <span class="nav-item nav-item--static" aria-disabled="true">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>
                        <span>Tahun Ajaran</span>
                    </span>
                </nav>

                <div class="sidebar-note">
                    <span class="sidebar-note-mark" aria-hidden="true">✦</span>
                    <p>Ruang belajar matematika yang rapi dan mudah diakses.</p>
                </div>
            </aside>

            <main class="main-panel">
                <header class="topbar">
                    <div class="breadcrumbs" aria-label="Breadcrumb">
                        <span>Panel Guru</span>
                        <span class="breadcrumb-divider" aria-hidden="true">/</span>
                        <strong>Soal</strong>
                    </div>
                    <div class="topbar-profile">
                        <span class="topbar-avatar" aria-hidden="true">IR</span>
                        <span>Bu Irma</span>
                        <svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7 5 5 5-5"/></svg>
                    </div>
                </header>

                <section class="page-content" aria-labelledby="page-title">
                    <div class="page-heading">
                        <div>
                            <p class="eyebrow">Konten pembelajaran</p>
                            <h1 id="page-title">Kelola Soal</h1>
                            <p class="page-description">Simpan tautan Google Drive soal yang dapat dibuka dan diunduh siswa.</p>
                        </div>
                        <div class="heading-decoration" aria-hidden="true">
                            <span class="decoration-sparkle">✳</span>
                            <span class="decoration-circle"></span>
                            <span class="decoration-dot"></span>
                        </div>
                    </div>

                    <label class="search-field">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                        <span class="sr-only">Cari soal</span>
                        <input type="search" placeholder="Cari soal..." autocomplete="off">
                        <span class="search-shortcut" aria-hidden="true">⌕</span>
                    </label>

                    <section class="question-card" aria-label="Daftar soal">
                        <div class="drive-notice" role="note">
                            <span class="notice-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="M4 10V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4"/><rect x="3" y="10" width="11" height="11" rx="2"/><path d="M7 15h3m-3 3h3"/></svg>
                            </span>
                            <p>Pastikan file Drive diatur <strong>“siapa saja yang memiliki link dapat melihat”</strong>.</p>
                        </div>

                        <div class="table-toolbar">
                            <div>
                                <h2>Daftar soal</h2>
                                <p>File latihan matematika untuk siswa</p>
                            </div>
                            <span class="item-count">2 soal</span>
                        </div>

                        <div class="table-scroll">
                            <table class="questions-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Judul soal</th>
                                        <th scope="col">Tipe file</th>
                                        <th scope="col">Tautan Drive</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>
                                            <div class="question-title">
                                                <span class="file-icon file-icon--lavender" aria-hidden="true">
                                                    <svg viewBox="0 0 24 24"><path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M14 3v6h6m-8 3v4m0 2h.01"/></svg>
                                                </span>
                                                <span>Latihan 01 — Konsep Dasar Aritmetika</span>
                                            </div>
                                        </td>
                                        <td><span class="file-type">PDF</span></td>
                                        <td><span class="drive-link"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.07 0l3-3A5 5 0 0 0 13 2.93l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.07 0l-3 3A5 5 0 0 0 11 21.07l1.71-1.71"/></svg>drive.google.com</span></td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <div class="question-title">
                                                <span class="file-icon file-icon--cream" aria-hidden="true">
                                                    <svg viewBox="0 0 24 24"><path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M14 3v6h6m-8 3v4m0 2h.01"/></svg>
                                                </span>
                                                <span>Latihan 02 — Operasi Matriks</span>
                                            </div>
                                        </td>
                                        <td><span class="file-type">PDF</span></td>
                                        <td><span class="drive-link"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.07 0l3-3A5 5 0 0 0 13 2.93l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.07 0l-3 3A5 5 0 0 0 11 21.07l1.71-1.71"/></svg>drive.google.com</span></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="card-footer">
                            <span class="footer-check" aria-hidden="true">✓</span>
                            Siswa membuka file soal langsung dari tautan yang tersedia.
                        </div>
                    </section>

                    <p class="page-footnote">Soal disediakan dalam bentuk file Docs atau PDF sesuai kebutuhan pembelajaran.</p>
                </section>
            </main>
        </div>
    </body>
</html>
