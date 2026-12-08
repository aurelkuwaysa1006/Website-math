@extends('layouts.student')

@section('title', $title.' - Belajar Matematika')

@section('content')
    <section class="listing-page">
        <div class="page-heading">
            <p class="eyebrow">{{ request()->routeIs('student.assignments.contents') ? 'Tugas pembelajaran' : 'Ruang belajar siswa' }}</p>
            <h1>{{ $title }}</h1>
            <p class="page-description">
                @if ($title === 'Kokurikuler')
                    Materi dan LKPD untuk kegiatan kokurikuler.
                @elseif ($title === 'Tugas')
                    LKPD dan soal latihan yang tersedia untuk pembelajaran matematika.
                @elseif ($title === 'LKPD')
                    Buka dan unduh lembar kerja. Pengerjaan serta pengumpulan dilakukan di luar website.
                @elseif ($title === 'Soal')
                    Buka berkas latihan yang disiapkan untuk pembelajaran matematika.
                @else
                    Buka materi di tab baru atau unduh berkas pembelajaran matematika.
                @endif
            </p>
            @if (request()->routeIs('student.assignments.contents'))
                <a class="text-link" href="{{ route('student.assignments') }}">← Kembali ke Tugas</a>
            @endif
        </div>

        @unless ($title === 'Kokurikuler')
            <form class="filter-panel" method="GET" action="{{ url()->current() }}">
                <label class="search-input">
                    <span class="sr-only">Cari berdasarkan judul</span>
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari {{ strtolower($title) }}...">
                </label>
                @if ($categories->isNotEmpty())
                    <label>
                        <span class="sr-only">Kategori atau bab</span>
                        <select name="category">
                            <option value="">Semua kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <button class="button button--primary" type="submit">Terapkan</button>
            </form>
        @endunless

        <div class="results-heading">
            <h2>{{ $contents->total() }} {{ strtolower($title) }}</h2>
            @if (request()->query())
                <a class="text-link" href="{{ url()->current() }}">Hapus filter</a>
            @endif
        </div>

        @if ($contents->isNotEmpty())
            <div class="resource-grid">
                @foreach ($contents as $content)
                    <article class="resource-card">
                        <div class="resource-card-top">
                            @if (request()->routeIs('student.assignments.contents'))
                                <span class="content-badge">{{ strtoupper($content->type) }}</span>
                            @endif
                            <span class="file-type">{{ $content->external_url ? 'LINK' : strtoupper(pathinfo((string) $content->original_file_name, PATHINFO_EXTENSION)) }}</span>
                            @if ($content->category)
                                <span class="content-badge">{{ $content->category }}</span>
                            @endif
                        </div>
                        <h3>{{ $content->title }}</h3>
                        <p>{{ $content->description ?: 'Berkas pembelajaran dari Bu Irma.' }}</p>
                        @unless ($title === 'Kokurikuler')
                            <div class="resource-meta">
                                @if ($content->academicYear)
                                    <span>{{ $content->academicYear->name }}</span>
                                @endif
                                @if ($content->rombel)
                                    <span>{{ $content->rombel->name }}</span>
                                @endif
                            </div>
                        @endunless
                        <div class="resource-card-actions">
                            @if ($content->external_url)
                                <a class="button button--primary" href="{{ $content->external_url }}" target="_blank" rel="noopener noreferrer">
                                    Buka di Google Drive <span aria-hidden="true">↗</span>
                                </a>
                            @else
                                @if ($content->supportsPreview())
                                    <a class="button button--primary" href="{{ route('student.files.preview', $content) }}" target="_blank" rel="noopener">
                                        Buka berkas <span aria-hidden="true">↗</span>
                                    </a>
                                @endif
                                <a class="button button--soft" href="{{ route('student.files.show', $content) }}">
                                    Unduh berkas <span aria-hidden="true">↓</span>
                                </a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $contents->links() }}</div>
        @else
            <div class="empty-state">
                <span class="empty-state-mark" aria-hidden="true">✦</span>
                <h2>Belum ada {{ strtolower($title) }}</h2>
                <p>Konten akan tampil di sini setelah Bu Irma menambahkannya.</p>
            </div>
        @endif
    </section>
@endsection
