@extends('layouts.admin')

@section('title', ($assessment->exists ? 'Ubah' : 'Tambah').' Penilaian')

@section('content')
<div class="admin-page-heading">
    <div>
        <p class="eyebrow">Penilaian melalui Google Form</p>
        <h1>{{ $assessment->exists ? 'Ubah penilaian' : 'Tambah penilaian' }}</h1>
    </div>
    <a class="button button--soft" href="{{ route('admin.penilaian.index') }}">Kembali</a>
</div>
<form class="admin-form" method="POST" action="{{ $assessment->exists ? route('admin.penilaian.update', $assessment) : route('admin.penilaian.store') }}">
    @csrf @if ($assessment->exists) @method('PUT') @endif
    <div class="form-grid">
        <label class="form-field"><span>Jenis penilaian <b>*</b></span>
            <select name="type" required>
                @foreach (['remedial' => 'Remedial', 'diagnostic' => 'Asesmen Diagnostik', 'quiz' => 'Kuis'] as $value => $label)
                <option value="{{ $value }}" @selected(old('type', $assessment->type) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('type')<small class="field-error">{{ $message }}</small>@enderror
        </label>
        <label class="form-field"><span>Judul <b>*</b></span><input type="text" name="title" value="{{ old('title', $assessment->title) }}" maxlength="180" required>@error('title')<small class="field-error">{{ $message }}</small>@enderror</label>
        <label class="form-field form-field--full"><span>Deskripsi</span><textarea name="description" rows="4" maxlength="10000">{{ old('description', $assessment->description) }}</textarea>@error('description')<small class="field-error">{{ $message }}</small>@enderror</label>
        <label class="form-field form-field--full"><span>Tautan Google Form <b>*</b></span><input type="url" name="google_form_url" value="{{ old('google_form_url', $assessment->google_form_url) }}" maxlength="2048" placeholder="https://forms.google.com/..." required>@error('google_form_url')<small class="field-error">{{ $message }}</small>@enderror</label>
        <label class="form-field"><span>Waktu dibuka <b>*</b></span><input type="datetime-local" name="opens_at" value="{{ old('opens_at', $assessment->opens_at?->format('Y-m-d\TH:i')) }}" required>@error('opens_at')<small class="field-error">{{ $message }}</small>@enderror</label>
        <label class="form-field"><span>Waktu ditutup <b>*</b></span><input type="datetime-local" name="closes_at" value="{{ old('closes_at', $assessment->closes_at?->format('Y-m-d\TH:i')) }}" required>@error('closes_at')<small class="field-error">{{ $message }}</small>@enderror</label>
    </div>
    <div class="form-actions"><a class="button button--soft" href="{{ route('admin.penilaian.index') }}">Batal</a><button class="button button--primary" type="submit">{{ $assessment->exists ? 'Simpan perubahan' : 'Terbitkan penilaian' }}</button></div>
</form>
@endsection