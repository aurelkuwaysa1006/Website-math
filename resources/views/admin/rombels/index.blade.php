@extends('layouts.admin')

@section('title', 'Rombel')

@section('content')
    <div class="admin-page-heading"><div><p class="eyebrow">Data kelas</p><h1>Rombel</h1><p>Setiap rombel terkait dengan satu tahun ajaran.</p></div><a class="button button--primary" href="{{ route('admin.rombel.create') }}">+ Tambah rombel</a></div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Nama rombel</th><th>Tahun ajaran</th><th>Status tahun</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($rombels as $rombel)
                    <tr>
                        <td data-label="Nama rombel"><strong>{{ $rombel->name }}</strong></td>
                        <td data-label="Tahun ajaran">{{ $rombel->academicYear->name }}</td>
                        <td data-label="Status tahun"><span class="status-pill {{ $rombel->academicYear->is_archived ? 'status-pill--closed' : 'status-pill--open' }}">{{ $rombel->academicYear->is_archived ? 'Diarsipkan' : 'Aktif' }}</span></td>
                        <td data-label="Aksi"><div class="table-actions">
                            <a class="button button--small button--soft" href="{{ route('admin.rombel.edit', $rombel) }}">Ubah</a>
                            <form method="POST" action="{{ route('admin.rombel.destroy', $rombel) }}" data-confirm="{{ $rombel->enrollments_count > 0 ? 'Hapus rombel '.$rombel->name.' beserta '.$rombel->enrollments_count.' data siswanya?' : 'Hapus rombel '.$rombel->name.'?' }}">
                                @csrf @method('DELETE')
                                <button class="button button--small button--danger" type="submit">Hapus</button>
                            </form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td class="table-empty" colspan="4">Belum ada rombel. Tambahkan tahun ajaran aktif terlebih dahulu.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $rombels->links() }}</div>
@endsection
