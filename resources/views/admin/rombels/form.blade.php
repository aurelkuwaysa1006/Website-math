@extends('layouts.admin')

@section('title', ($rombel->exists ? 'Ubah' : 'Tambah').' Rombel')

@section('content')
    <div class="admin-page-heading"><div><p class="eyebrow">Data kelas</p><h1>{{ $rombel->exists ? 'Ubah rombel' : 'Tambah rombel' }}</h1></div><a class="button button--soft" href="{{ route('admin.rombel.index') }}">Kembali</a></div>
    <form class="admin-form" method="POST" action="{{ $rombel->exists ? route('admin.rombel.update', $rombel) : route('admin.rombel.store') }}">
        @csrf @if ($rombel->exists) @method('PUT') @endif
        <div class="form-grid">
            <label class="form-field"><span>Tahun ajaran <b>*</b></span>
                <select name="academic_year_id" required>
                    <option value="">Pilih tahun ajaran aktif</option>
                    @foreach ($academicYears as $academicYear)
                        <option value="{{ $academicYear->id }}" @selected((string) old('academic_year_id', $rombel->academic_year_id) === (string) $academicYear->id)>{{ $academicYear->name }}</option>
                    @endforeach
                </select>
                @error('academic_year_id')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field"><span>Nama rombel <b>*</b></span><input type="text" name="name" value="{{ old('name', $rombel->name) }}" maxlength="100" placeholder="Contoh: PPLG X-1" required>@error('name')<small class="field-error">{{ $message }}</small>@enderror</label>
        </div>
        @if ($rombel->exists)<p class="form-note">Rombel dengan data siswa atau tugas terkait tidak dapat dihapus.</p>@endif
        <div class="form-actions"><a class="button button--soft" href="{{ route('admin.rombel.index') }}">Batal</a><button class="button button--primary" type="submit">{{ $rombel->exists ? 'Simpan perubahan' : 'Simpan rombel' }}</button></div>
    </form>
@endsection
