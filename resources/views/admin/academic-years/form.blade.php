@extends('layouts.admin')

@section('title', ($academicYear->exists ? 'Ubah' : 'Tambah').' Tahun Ajaran')

@section('content')
    <div class="admin-page-heading"><div><p class="eyebrow">Pengelolaan tahun</p><h1>{{ $academicYear->exists ? 'Ubah tahun ajaran' : 'Tambah tahun ajaran' }}</h1></div><a class="button button--soft" href="{{ route('admin.academic-years.index') }}">Kembali</a></div>
    <form class="admin-form" method="POST" action="{{ $academicYear->exists ? route('admin.academic-years.update', $academicYear) : route('admin.academic-years.store') }}">
        @csrf @if ($academicYear->exists) @method('PUT') @endif
        <div class="form-grid">
            <label class="form-field form-field--full"><span>Nama tahun ajaran <b>*</b></span><input type="text" name="name" value="{{ old('name', $academicYear->name) }}" maxlength="20" placeholder="Contoh: 2026/2027" required>@error('name')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="form-field form-field--full"><span>Tautan rekapan nilai Google Sheets</span><input type="url" name="google_sheet_url" value="{{ old('google_sheet_url', $academicYear->google_sheet_url) }}" maxlength="2048" placeholder="https://docs.google.com/spreadsheets/...">@error('google_sheet_url')<small class="field-error">{{ $message }}</small>@enderror</label>
        </div>
        @unless ($academicYear->exists)<p class="form-note">Saat tahun ajaran baru dibuat, tahun aktif sebelumnya akan diarsipkan.</p>@endunless
        <div class="form-actions"><a class="button button--soft" href="{{ route('admin.academic-years.index') }}">Batal</a><button class="button button--primary" type="submit">{{ $academicYear->exists ? 'Simpan perubahan' : 'Simpan tahun ajaran' }}</button></div>
    </form>
@endsection
