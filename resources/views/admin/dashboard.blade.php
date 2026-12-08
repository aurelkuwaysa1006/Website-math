@extends('layouts.admin')

@section('title', 'Dashboard Admin')

@section('content')
    <div class="admin-page-heading">
        <div>
            <p class="eyebrow">Area Bu Irma</p>
            <h1>Selamat datang, Bu Irma</h1>
            <p>Kelola pembelajaran dan administrasi matematika dari satu tempat.</p>
        </div>
        @if ($activeYear)
            <span class="year-chip">Tahun ajaran aktif · {{ $activeYear->name }}</span>
        @else
            <a class="year-chip year-chip--warning" href="{{ route('admin.academic-years.create') }}">Tambahkan tahun ajaran aktif</a>
        @endif
    </div>

    <div class="stat-grid">
        <a class="stat-card stat-card--lavender" href="{{ route('admin.content.index', 'materi') }}">
            <span class="stat-label">Konten pembelajaran</span>
            <strong>{{ $contentCount }}</strong>
            <span class="stat-note">Materi, LKPD, dan soal</span>
        </a>
        <a class="stat-card stat-card--blue" href="{{ route('admin.penilaian.index') }}">
            <span class="stat-label">Penilaian</span>
            <strong>{{ $assessmentCount }}</strong>
            <span class="stat-note">Remedial, diagnostik, dan kuis</span>
        </a>
    </div>

    <section class="admin-section">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Aktivitas konten</p>
                <h2>Konten terbaru</h2>
            </div>
            <a class="text-link" href="{{ route('admin.content.index', 'materi') }}">Kelola konten</a>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Judul</th><th>Jenis</th><th>Kategori / Bab</th><th>Tanggal ditambahkan</th></tr></thead>
                <tbody>
                    @forelse ($latestContents as $content)
                        <tr>
                            <td data-label="Judul"><strong>{{ $content->title }}</strong></td>
                            <td data-label="Jenis"><span class="content-badge">{{ strtoupper(str_replace('_', ' ', $content->type)) }}</span></td>
                            <td data-label="Kategori / Bab">{{ $content->category ?: '—' }}</td>
                            <td data-label="Tanggal">{{ $content->created_at->format('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td class="table-empty" colspan="4">Belum ada konten. Mulai dengan menambahkan materi, LKPD, atau soal.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
