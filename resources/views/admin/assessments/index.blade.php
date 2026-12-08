@extends('layouts.admin')

@section('title', 'Kelola Penilaian')

@section('content')
    <div class="admin-page-heading">
        <div>
            <p class="eyebrow">Remedial · Asesmen Diagnostik · Kuis</p>
            <h1>Kelola Penilaian</h1>
            <p>Atur jadwal buka dan tutup serta tautan Google Form.</p>
        </div>
        <a class="button button--primary" href="{{ route('admin.penilaian.create') }}">+ Tambah penilaian</a>
    </div>
    <form class="admin-filter" method="GET" action="{{ route('admin.penilaian.index') }}">
        <label class="search-input"><span class="sr-only">Cari penilaian</span><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari penilaian..."></label>
        <label><span class="sr-only">Jenis penilaian</span>
            <select name="type">
                <option value="">Semua jenis</option>
                @foreach (['remedial' => 'Remedial', 'diagnostic' => 'Asesmen Diagnostik', 'quiz' => 'Kuis'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button class="button button--soft" type="submit">Filter</button>
    </form>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Penilaian</th><th>Jenis</th><th>Jadwal</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($assessments as $assessment)
                    <tr>
                        <td data-label="Penilaian"><strong>{{ $assessment->title }}</strong><span class="table-subtext">{{ \Illuminate\Support\Str::limit($assessment->description, 80) }}</span></td>
                        <td data-label="Jenis">{{ ['remedial' => 'Remedial', 'diagnostic' => 'Asesmen Diagnostik', 'quiz' => 'Kuis'][$assessment->type] }}</td>
                        <td data-label="Jadwal"><span>{{ $assessment->opens_at->format('d M Y, H:i') }}</span><span class="table-subtext">s.d. {{ $assessment->closes_at->format('d M Y, H:i') }}</span></td>
                        <td data-label="Status"><span class="status-pill {{ $assessment->isOpen() ? 'status-pill--open' : 'status-pill--closed' }}">{{ $assessment->isOpen() ? 'Dibuka' : (now()->lt($assessment->opens_at) ? 'Terjadwal' : 'Ditutup') }}</span></td>
                        <td data-label="Aksi"><div class="table-actions">
                            <a class="button button--small button--soft" href="{{ route('admin.penilaian.edit', $assessment) }}">Ubah</a>
                            <form method="POST" action="{{ route('admin.penilaian.destroy', $assessment) }}" data-confirm="Hapus penilaian ini?">
                                @csrf @method('DELETE')
                                <button class="button button--small button--danger" type="submit">Hapus</button>
                            </form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td class="table-empty" colspan="5">Belum ada penilaian. Tambahkan tautan Google Form beserta jadwalnya.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $assessments->links() }}</div>
@endsection
