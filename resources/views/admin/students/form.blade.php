@extends('layouts.admin')

@section('title', ($student->exists ? 'Ubah' : 'Tambah').' Siswa')

@section('content')
    <div class="admin-page-heading"><div><p class="eyebrow">Data siswa</p><h1>{{ $student->exists ? 'Ubah data siswa' : 'Tambah siswa' }}</h1><p>Rombel siswa dicatat untuk tahun ajaran aktif.</p></div><a class="button button--soft" href="{{ route('admin.siswa.index') }}">Kembali</a></div>
    <form class="admin-form" method="POST" action="{{ route('admin.siswa.update', $student) }}">
        @csrf @if ($student->exists) @method('PUT') @endif
        <div class="form-grid">
            <label class="form-field"><span>Nama siswa <b>*</b></span><input type="text" name="name" value="{{ old('name', $student->name) }}" maxlength="160" required>@error('name')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="form-field"><span>NIS <b>*</b></span><input type="text" name="nis" value="{{ old('nis', $student->nis) }}" maxlength="32" required>@error('nis')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="form-field"><span>Rayon <b>*</b></span><input type="text" name="rayon" value="{{ old('rayon', $student->rayon) }}" maxlength="100" placeholder="Contoh: Cisarua 1" required>@error('rayon')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="form-field"><span>Tahun ajaran aktif <b>*</b></span>
                <select name="academic_year_id" id="academic-year-select" required>
                    <option value="">Pilih tahun ajaran</option>
                    @foreach ($academicYears as $academicYear)
                        <option value="{{ $academicYear->id }}" @selected((string) old('academic_year_id', $selectedYearId) === (string) $academicYear->id)>{{ $academicYear->name }}</option>
                    @endforeach
                </select>
                @error('academic_year_id')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field"><span>Rombel <b>*</b></span>
                <select name="rombel_id" id="rombel-select" required>
                    <option value="">Pilih rombel</option>
                    @foreach ($rombels as $rombel)
                        <option value="{{ $rombel->id }}" data-academic-year="{{ $rombel->academic_year_id }}" @selected((string) old('rombel_id', $selectedRombelId) === (string) $rombel->id)>{{ $rombel->name }}</option>
                    @endforeach
                </select>
                @error('rombel_id')<small class="field-error">{{ $message }}</small>@enderror
            </label>
        </div>
        <div class="form-actions"><a class="button button--soft" href="{{ route('admin.siswa.index') }}">Batal</a><button class="button button--primary" type="submit">{{ $student->exists ? 'Simpan perubahan' : 'Simpan siswa' }}</button></div>
    </form>
@endsection
