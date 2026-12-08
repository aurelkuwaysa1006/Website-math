@extends('layouts.admin')

@section('title', 'Rekapan Nilai / Kompetensi')

@section('content')
    <div class="admin-page-heading">
        <div>
            <p class="eyebrow">Rekapan khusus Bu Irma</p>
            <h1>Rekapan Nilai / Kompetensi</h1>
            <p>Pilih tahun ajaran untuk melihat dan mengelola rekapan nilai per rombel.</p>
        </div>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Tahun ajaran</th><th>Status</th><th>Jumlah rombel</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($academicYears as $academicYear)
                    <tr>
                        <td data-label="Tahun ajaran"><strong>{{ $academicYear->name }}</strong></td>
                        <td data-label="Status"><span class="status-pill {{ $academicYear->is_archived ? 'status-pill--closed' : 'status-pill--open' }}">{{ $academicYear->is_archived ? 'Diarsipkan' : 'Aktif' }}</span></td>
                        <td data-label="Jumlah rombel">{{ $academicYear->rombels_count }} rombel</td>
                        <td data-label="Aksi">
                            <a class="button button--small button--primary" href="{{ route('admin.recaps.show', $academicYear) }}">Lihat rekapan rombel</a>
                        </td>
                    </tr>
                @empty
                    <tr><td class="table-empty" colspan="4">Belum ada tahun ajaran. Tambahkan tahun ajaran terlebih dahulu.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $academicYears->links() }}</div>
@endsection
