@extends('layouts.admin')

@section('title', 'Impor Data Siswa')

@section('content')
    <div class="admin-page-heading"><div><p class="eyebrow">Data siswa</p><h1>Impor data siswa</h1><p>Unggah berkas CSV berisi daftar siswa per rombel — rombel baru dibuat otomatis.</p></div><a class="button button--soft" href="{{ route('admin.siswa.index') }}">Kembali</a></div>
    <form class="admin-form" method="POST" action="{{ route('admin.siswa.import.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="form-grid">
            <label class="form-field"><span>Tahun ajaran aktif <b>*</b></span>
                <select name="academic_year_id" required>
                    <option value="">Pilih tahun ajaran</option>
                    @foreach ($academicYears as $academicYear)
                        <option value="{{ $academicYear->id }}" @selected((string) old('academic_year_id') === (string) $academicYear->id)>{{ $academicYear->name }}</option>
                    @endforeach
                </select>
                @error('academic_year_id')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field"><span>Berkas CSV <b>*</b></span><input type="file" name="file" accept=".csv,text/csv" required>@error('file')<small class="field-error">{{ $message }}</small>@enderror</label>
        </div>
        <div class="notice notice--success">
            <p><strong>Cara menyiapkan berkas (dari Excel: File &gt; Simpan Sebagai &gt; CSV):</strong></p>
            <ul>
                <li>Baris pertama berisi judul kolom: <code>nis, nama, rombel, rayon</code> — satu baris satu siswa.</li>
                <li>Satu berkas boleh berisi banyak rombel; nama di kolom rombel yang menentukan.</li>
                <li>Rombel yang belum ada di tahun ajaran terpilih dibuat otomatis.</li>
                <li>NIS yang sudah terdaftar diperbarui lalu dipindahkan ke rombel sesuai berkas.</li>
                <li>Pemisah koma atau titik koma dideteksi otomatis; ukuran berkas maksimum 2 MB.</li>
            </ul>
        </div>
        <div class="form-actions"><a class="button button--soft" href="{{ route('admin.siswa.index') }}">Batal</a><button class="button button--primary" type="submit">Impor siswa</button></div>
    </form>
@endsection
