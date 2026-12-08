@extends('layouts.admin')

@section('title', 'Kelola Video')

@section('content')
    <div class="admin-page-heading">
        <div>
            <p class="eyebrow">Galeri video siswa</p>
            <h1>Kelola Video</h1>
            <p>Unggah video pembelajaran yang tampil di halaman Video siswa.</p>
        </div>
    </div>

    <section class="admin-section">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Unggah baru</p>
                <h2>Tambah video</h2>
            </div>
        </div>
        <form class="admin-form" method="POST" action="{{ route('admin.videos.store') }}" enctype="multipart/form-data">
            @csrf
            <label class="form-field">
                <span>Judul video</span>
                <input type="text" name="title" value="{{ old('title') }}" maxlength="180" required>
            </label>
            <label class="form-field">
                <span>Deskripsi (opsional)</span>
                <textarea name="description" rows="2" maxlength="1000">{{ old('description') }}</textarea>
            </label>
            <label class="form-field">
                <span>File video (MP4, WebM, OGG, atau MOV · maksimal 50 MB)</span>
                <input type="file" name="file" accept="video/mp4,video/webm,video/ogg,video/quicktime" required>
            </label>
            <div class="form-actions">
                <button class="button button--primary" type="submit">Unggah video</button>
            </div>
        </form>
    </section>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Video</th><th>Ukuran</th><th>Tanggal diunggah</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($videos as $video)
                    <tr>
                        <td data-label="Video"><strong>{{ $video->title }}</strong><span class="table-subtext">{{ \Illuminate\Support\Str::limit($video->description, 80) }}</span></td>
                        <td data-label="Ukuran">{{ number_format($video->file_size / 1048576, 1) }} MB</td>
                        <td data-label="Tanggal diunggah">{{ $video->created_at->format('d M Y') }}</td>
                        <td data-label="Aksi">
                            <div class="table-actions">
                                <form method="POST" action="{{ route('admin.videos.destroy', $video) }}" data-confirm="Hapus video {{ $video->title }}?">
                                    @csrf @method('DELETE')
                                    <button class="button button--small button--danger" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td class="table-empty" colspan="4">Belum ada video. Unggah video pertama lewat formulir di atas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $videos->links() }}</div>
@endsection
