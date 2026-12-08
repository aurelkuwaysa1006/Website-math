@extends('layouts.admin')

@section('title', 'Administrasi Guru')

@section('content')
    <div class="admin-page-heading"><div><p class="eyebrow">Area khusus Bu Irma</p><h1>Administrasi Guru</h1><p>Simpan dan buka berkas perangkat ajar secara privat.</p></div><a class="button button--primary" href="{{ route('admin.teacher-documents.create') }}">+ Tambah perangkat ajar</a></div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Nama perangkat</th><th>Kategori</th><th>Tahun ajaran</th><th>Berkas</th><th>Ditambahkan</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($documents as $document)
                    <tr>
                        <td data-label="Nama perangkat"><strong>{{ $document->title }}</strong></td>
                        <td data-label="Kategori">{{ $document->category ?: '—' }}</td>
                        <td data-label="Tahun ajaran">{{ $document->academicYear?->name ?: 'Umum' }}</td>
                        <td data-label="Berkas"><span class="file-type">{{ strtoupper(pathinfo($document->original_file_name, PATHINFO_EXTENSION)) }}</span> <span class="table-subtext">{{ number_format($document->file_size / 1048576, 1) }} MB</span></td>
                        <td data-label="Ditambahkan">{{ $document->created_at->format('d M Y') }}</td>
                        <td data-label="Aksi"><div class="table-actions">
                            <a class="button button--small button--soft" href="{{ route('admin.teacher-documents.download', $document) }}">Buka berkas</a>
                            <a class="button button--small button--soft" href="{{ route('admin.teacher-documents.edit', $document) }}">Ubah</a>
                            <form method="POST" action="{{ route('admin.teacher-documents.destroy', $document) }}" data-confirm="Hapus perangkat ajar {{ $document->title }}?">
                                @csrf @method('DELETE')
                                <button class="button button--small button--danger" type="submit">Hapus</button>
                            </form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td class="table-empty" colspan="6">Belum ada perangkat ajar. Tambahkan berkas untuk menyimpannya secara privat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $documents->links() }}</div>
@endsection
