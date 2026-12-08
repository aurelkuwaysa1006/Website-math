@extends('layouts.admin')

@section('title', ($document->exists ? 'Ubah' : 'Tambah').' Perangkat Ajar')

@section('content')
    <div class="admin-page-heading"><div><p class="eyebrow">Administrasi Guru</p><h1>{{ $document->exists ? 'Ubah perangkat ajar' : 'Tambah perangkat ajar' }}</h1><p>Format PDF, DOCX, atau PPTX; ukuran maksimal 50 MB. Berkas hanya dapat diakses admin.</p></div><a class="button button--soft" href="{{ route('admin.teacher-documents.index') }}">Kembali</a></div>
    <form class="admin-form" method="POST" enctype="multipart/form-data" action="{{ $document->exists ? route('admin.teacher-documents.update', $document) : route('admin.teacher-documents.store') }}">
        @csrf @if ($document->exists) @method('PUT') @endif
        <div class="form-grid">
            <label class="form-field form-field--full"><span>Nama perangkat ajar <b>*</b></span><input type="text" name="title" value="{{ old('title', $document->title) }}" maxlength="180" required>@error('title')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="form-field"><span>Kategori</span><input type="text" name="category" value="{{ old('category', $document->category) }}" maxlength="120">@error('category')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="form-field"><span>Tahun ajaran</span>
                <select name="academic_year_id">
                    <option value="">Umum / tidak ditentukan</option>
                    @foreach ($academicYears as $academicYear)
                        <option value="{{ $academicYear->id }}" @selected((string) old('academic_year_id', $document->academic_year_id) === (string) $academicYear->id)>{{ $academicYear->name }}{{ $academicYear->is_archived ? ' (arsip)' : '' }}</option>
                    @endforeach
                </select>
                @error('academic_year_id')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field form-field--full"><span>{{ $document->exists ? 'Ganti berkas' : 'Berkas' }} @unless ($document->exists)<b>*</b>@endunless</span><input type="file" name="file" accept=".pdf,.docx,.pptx" @required(! $document->exists)>@if ($document->exists)<small>Berkas saat ini: {{ $document->original_file_name }}. Kosongkan jika tidak ingin mengganti.</small>@endif @error('file')<small class="field-error">{{ $message }}</small>@enderror</label>
        </div>
        <div class="form-actions"><a class="button button--soft" href="{{ route('admin.teacher-documents.index') }}">Batal</a><button class="button button--primary" type="submit">{{ $document->exists ? 'Simpan perubahan' : 'Simpan perangkat ajar' }}</button></div>
    </form>
@endsection
