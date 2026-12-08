@extends('layouts.admin')

@section('title', 'Data Siswa')

@section('content')
    <div class="admin-page-heading"><div><p class="eyebrow">Nama · NIS · Rombel · Rayon</p><h1>Data Siswa</h1><p>Riwayat rombel siswa disimpan per tahun ajaran. Tambah siswa lewat impor CSV.</p></div><a class="button button--primary" href="{{ route('admin.siswa.import') }}">Impor CSV siswa</a></div>
    <form class="admin-filter" method="GET" action="{{ route('admin.siswa.index') }}">
        <label class="search-input"><span class="sr-only">Cari nama, NIS, atau rayon</span><input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama, NIS, atau rayon..."></label>
        <label><span class="sr-only">Tahun ajaran</span>
            <select name="academic_year_id">
                <option value="">Semua riwayat</option>
                @foreach ($academicYears as $academicYear)
                    <option value="{{ $academicYear->id }}" @selected((string) $selectedYearId === (string) $academicYear->id)>{{ $academicYear->name }}{{ $academicYear->is_archived ? ' (arsip)' : '' }}</option>
                @endforeach
            </select>
        </label>
        <button class="button button--soft" type="submit">Filter</button>
    </form>
    @if ($searchMode)
        <p class="table-subtext">Hasil pencarian “{{ request('q') }}” — semua rombel ditampilkan rata.</p>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Nama</th><th>NIS</th><th>Rayon</th><th>Tahun ajaran</th><th>Rombel</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($students as $student)
                        @php($enrollment = $student->enrollments->first())
                        <tr>
                            <td data-label="Nama"><strong>{{ $student->name }}</strong></td>
                            <td data-label="NIS">{{ $student->nis }}</td>
                            <td data-label="Rayon">{{ $student->rayon }}</td>
                            <td data-label="Tahun ajaran">{{ $enrollment?->academicYear?->name ?: '—' }}</td>
                            <td data-label="Rombel">{{ $enrollment?->rombel?->name ?: '—' }}</td>
                            <td data-label="Aksi"><div class="table-actions">
                                <a class="button button--small button--soft" href="{{ route('admin.siswa.edit', $student) }}">Ubah</a>
                                <form method="POST" action="{{ route('admin.siswa.destroy', $student) }}" data-confirm="Hapus data siswa {{ $student->name }} beserta riwayat rombelnya?">
                                    @csrf @method('DELETE')
                                    <button class="button button--small button--danger" type="submit">Hapus</button>
                                </form>
                            </div></td>
                        </tr>
                    @empty
                        <tr><td class="table-empty" colspan="6">Tidak ada siswa yang cocok dengan pencarian ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $students->links() }}</div>
    @else
        <div class="rombel-accordion" data-rombel-accordion>
            @forelse ($rombels as $rombel)
                <details class="rombel-group">
                    <summary>
                        <span class="rombel-group-name">
                            {{ $rombel->name }}
                            <small>{{ $rombel->academicYear?->name ?: 'Tanpa tahun ajaran' }}</small>
                        </span>
                        @php($importedAt = $rombel->enrollments_min_created_at ? \Illuminate\Support\Carbon::parse($rombel->enrollments_min_created_at)->translatedFormat('d M Y') : null)
                        <span class="rombel-group-meta">
                            <strong class="rombel-group-count">{{ $rombel->enrollments_count }} siswa</strong>
                            <span class="rombel-group-date">Diimpor {{ $importedAt ?? '—' }}</span>
                        </span>
                        <span class="rombel-group-chevron" aria-hidden="true">▾</span>
                    </summary>
                    <div class="rombel-group-body" data-rombel-body data-url="{{ route('admin.siswa.rombel.students', $rombel) }}">
                        <p class="rombel-group-loading">Memuat daftar siswa…</p>
                    </div>
                </details>
            @empty
                <div class="table-empty">Belum ada rombel pada pilihan tahun ajaran ini. Impor CSV untuk memulai.</div>
            @endforelse
        </div>
        <div class="pagination-wrap">{{ $rombels->links() }}</div>
    @endif
@endsection
