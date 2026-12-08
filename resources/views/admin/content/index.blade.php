@extends('layouts.admin')

@section('title', 'Kelola '.$label)

@section('content')
    <div class="admin-page-heading">
        <div>
            <p class="eyebrow">Konten pembelajaran</p>
            <h1>Kelola {{ $label }}</h1>
            <p>Konten langsung tersedia bagi siswa setelah disimpan.</p>
        </div>
        <a class="button button--primary" href="{{ route('admin.content.create', $type) }}">+ Tambah {{ $label }}</a>
    </div>

    @if (str_starts_with($type, 'kokurikuler_'))
        <div class="table-actions">
            <a class="button button--small {{ $type === 'kokurikuler_materi' ? 'button--primary' : 'button--soft' }}" href="{{ route('admin.content.index', 'kokurikuler_materi') }}">Materi kokurikuler</a>
            <a class="button button--small {{ $type === 'kokurikuler_lkpd' ? 'button--primary' : 'button--soft' }}" href="{{ route('admin.content.index', 'kokurikuler_lkpd') }}">LKPD kokurikuler</a>
        </div>
    @endif

    <form class="admin-filter" method="GET" action="{{ route('admin.content.index', $type) }}">
        <label class="search-input">
            <span class="sr-only">Cari {{ strtolower($label) }}</span>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari {{ strtolower($label) }}...">
        </label>
        <button class="button button--soft" type="submit">Cari</button>
    </form>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    @if (str_starts_with($type, 'kokurikuler_'))
                        <th>Tema</th>
                    @endif
                    @unless ($type === 'kokurikuler_materi')
                        <th>Judul</th>
                    @endunless
                    @unless (str_starts_with($type, 'kokurikuler_'))
                        <th>Kategori / Bab</th>
                    @endunless
                    <th>Tahun ajaran</th>
                    @unless (str_starts_with($type, 'kokurikuler_'))
                        <th>Rombel</th>
                    @endunless
                    @if ($type === 'kokurikuler_materi')
                        <th>Link</th>
                    @else
                        <th>Berkas</th>
                    @endif
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($contents as $content)
                    <tr>
                        @if (str_starts_with($type, 'kokurikuler_'))
                            <td data-label="Tema">{{ $type === 'kokurikuler_materi' ? $content->title : ($content->category ?: '—') }}</td>
                        @endif
                        @unless ($type === 'kokurikuler_materi')
                            <td data-label="Judul">
                                <strong>{{ $content->title }}</strong>
                                @if ($content->description)
                                    <span class="table-subtext">{{ \Illuminate\Support\Str::limit($content->description, 90) }}</span>
                                @endif
                            </td>
                        @endunless
                        @unless (str_starts_with($type, 'kokurikuler_'))
                            <td data-label="Kategori / Bab">{{ $content->category ?: '—' }}</td>
                        @endunless
                        <td data-label="Tahun ajaran">{{ $content->academicYear?->name ?: 'Semua tahun' }}</td>
                        @unless (str_starts_with($type, 'kokurikuler_'))
                            <td data-label="Rombel">{{ $content->rombel?->name ?: 'Semua rombel' }}</td>
                        @endunless
                        @if ($type === 'kokurikuler_materi')
                            <td data-label="Link">
                                @if ($content->external_url)
                                    <a class="table-link" href="{{ $content->external_url }}" target="_blank" rel="noopener noreferrer">Buka Drive ↗</a>
                                @else
                                    <span class="table-subtext">—</span>
                                @endif
                            </td>
                        @else
                            <td data-label="Berkas">
                                <span class="file-type">{{ strtoupper(pathinfo($content->original_file_name, PATHINFO_EXTENSION)) }}</span>
                                @if ($type === 'soal' && $content->answer_key_path)
                                    <a class="table-link" href="{{ route('admin.content.answer-key', $content) }}">Kunci jawaban</a>
                                @endif
                            </td>
                        @endif
                        <td data-label="Aksi">
                            <div class="table-actions">
                                <a class="button button--small button--soft" href="{{ route('admin.content.edit', [$type, $content]) }}">Ubah</a>
                                <form method="POST" action="{{ route('admin.content.destroy', [$type, $content]) }}" data-confirm="Hapus {{ $label }} ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="button button--small button--danger" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="table-empty" colspan="{{ $type === 'kokurikuler_materi' ? 4 : (str_starts_with($type, 'kokurikuler_') ? 5 : 6) }}">Belum ada {{ strtolower($label) }}. Tambahkan konten pertama.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $contents->links() }}</div>
@endsection
