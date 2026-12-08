@extends('layouts.admin')

@section('title', 'Rekapan Rombel · '.$academicYear->name)

@section('breadcrumb', 'Rekapan · '.$academicYear->name)

@section('content')
    <div class="admin-page-heading">
        <div>
            <p class="eyebrow">Tahun ajaran {{ $academicYear->name }}</p>
            <h1>Rekapan per Rombel</h1>
            <p>Setiap rombel memiliki rekapan Google Sheets tersendiri. Tambahkan tautannya untuk melihat nilai/kompetensi siswa.</p>
        </div>
        <a class="button button--soft" href="{{ route('admin.recaps.index') }}">Kembali ke tahun ajaran</a>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Rombel</th><th>Tautan rekapan Google Sheets</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($rombels as $rombel)
                    <tr>
                        <td data-label="Rombel"><strong>{{ $rombel->name }}</strong></td>
                        <td data-label="Tautan">
                            @if ($rombel->google_sheet_url)
                                <a class="table-link" href="{{ $rombel->google_sheet_url }}" target="_blank" rel="noopener noreferrer">Buka rekapan ↗</a>
                            @else
                                <span class="table-subtext">Tautan belum ditambahkan</span>
                            @endif
                        </td>
                        <td data-label="Aksi">
                            <details class="inline-editor">
                                <summary class="button button--small button--soft">Tambah / ubah tautan</summary>
                                <form class="inline-editor-form" method="POST" action="{{ route('admin.recaps.update', [$academicYear, $rombel]) }}">
                                    @csrf @method('PUT')
                                    <label class="form-field"><span>Tautan Google Sheets</span><input type="url" name="google_sheet_url" value="{{ old('google_sheet_url', $rombel->google_sheet_url) }}" maxlength="2048" placeholder="https://docs.google.com/spreadsheets/..."></label>
                                    <button class="button button--small button--primary" type="submit">Simpan</button>
                                </form>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr><td class="table-empty" colspan="3">Belum ada rombel pada tahun ajaran ini. Tambahkan rombel terlebih dahulu di menu Rombel.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
