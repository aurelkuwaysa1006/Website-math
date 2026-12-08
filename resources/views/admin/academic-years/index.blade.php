@extends('layouts.admin')

@section('title', 'Tahun Ajaran')

@section('content')
    <div class="admin-page-heading">
        <div><p class="eyebrow">Pengelolaan tahun</p><h1>Tahun Ajaran</h1><p>Tahun lama diarsipkan agar data dan rekapan tetap tersimpan.</p></div>
        <a class="button button--primary" href="{{ route('admin.academic-years.create') }}">+ Tambah tahun ajaran</a>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Tahun ajaran</th><th>Status</th><th>Rombel</th><th>Rekapan</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($academicYears as $academicYear)
                    <tr>
                        <td data-label="Tahun ajaran"><strong>{{ $academicYear->name }}</strong></td>
                        <td data-label="Status"><span class="status-pill {{ $academicYear->is_archived ? 'status-pill--closed' : 'status-pill--open' }}">{{ $academicYear->is_archived ? 'Diarsipkan' : 'Aktif' }}</span></td>
                        <td data-label="Rombel">{{ $academicYear->rombels_count }}</td>
                        <td data-label="Rekapan">
                            @if ($academicYear->google_sheet_url)
                                <a class="table-link" href="{{ $academicYear->google_sheet_url }}" target="_blank" rel="noopener noreferrer">Buka Sheets ↗</a>
                            @else
                                <span class="table-subtext">Belum diisi</span>
                            @endif
                        </td>
                        <td data-label="Aksi"><div class="table-actions">
                            <a class="button button--small button--soft" href="{{ route('admin.academic-years.edit', $academicYear) }}">Ubah</a>
                            @if ($academicYear->is_archived)
                                <form method="POST" action="{{ route('admin.academic-years.restore', $academicYear) }}" data-confirm="Pulihkan tahun ajaran {{ $academicYear->name }} menjadi aktif?">
                                    @csrf @method('PATCH')
                                    <button class="button button--small button--primary" type="submit">Pulihkan</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.academic-years.archive', $academicYear) }}" data-confirm="Arsipkan tahun ajaran {{ $academicYear->name }}? Data tetap disimpan.">
                                    @csrf @method('PATCH')
                                    <button class="button button--small button--danger" type="submit">Arsipkan</button>
                                </form>
                            @endif
                        </div></td>
                    </tr>
                @empty
                    <tr><td class="table-empty" colspan="5">Belum ada tahun ajaran. Tambahkan tahun ajaran untuk mulai mengelola rombel.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $academicYears->links() }}</div>
@endsection
