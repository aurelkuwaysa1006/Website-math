@extends('layouts.admin')

@section('title', ($content->exists ? 'Ubah ' : 'Tambah ').$label)

@section('content')
    <div class="admin-page-heading">
        <div>
            <p class="eyebrow">{{ $label }}</p>
            <h1>{{ $content->exists ? 'Ubah '.$label : 'Tambah '.$label }}</h1>
            @if ($type === 'kokurikuler_materi')
                <p>Cukup tempelkan link Google Drive; isi materi sudah tersimpan di dalam Drive-nya.</p>
            @else
                <p>Format berkas PDF, DOCX, atau PPTX; ukuran maksimal 50 MB.</p>
            @endif
        </div>
        <a class="button button--soft" href="{{ route('admin.content.index', $type) }}">Kembali</a>
    </div>

    <form
        class="admin-form"
        method="POST"
        enctype="multipart/form-data"
        action="{{ $content->exists ? route('admin.content.update', [$type, $content]) : route('admin.content.store', $type) }}"
    >
        @csrf
        @if ($content->exists)
            @method('PUT')
        @endif

        <div class="form-grid">
            <label class="form-field form-field--full">
                <span>{{ $type === 'kokurikuler_materi' ? 'Tema / Judul' : 'Judul' }} <b>*</b></span>
                <input type="text" name="title" value="{{ old('title', $content->title) }}" maxlength="180" required>
                @error('title')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field form-field--full">
                <span>Deskripsi</span>
                <textarea name="description" rows="4" maxlength="10000">{{ old('description', $content->description) }}</textarea>
                @error('description')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            @unless (str_starts_with($type, 'kokurikuler_'))
            <label class="form-field form-field--full">
                <span>Kategori / Bab</span>
                <input type="text" name="category" value="{{ old('category', $content->category) }}" maxlength="120">
                @error('category')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            @endunless
            @unless (str_starts_with($type, 'kokurikuler_'))
                <label class="form-field">
                    <span>Tahun ajaran <b>*</b></span>
                    <select name="academic_year_id" id="academic-year-select" required>
                        @foreach ($academicYears as $academicYear)
                            <option value="{{ $academicYear->id }}" @selected((string) old('academic_year_id', $content->academic_year_id) === (string) $academicYear->id)>
                                {{ $academicYear->name }}{{ $academicYear->is_archived ? ' (arsip)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('academic_year_id')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <label class="form-field">
                    <span>Rombel</span>
                    <select name="rombel_id" id="rombel-select">
                        <option value="">Semua rombel</option>
                        @foreach ($rombels as $rombel)
                            <option
                                value="{{ $rombel->id }}"
                                data-academic-year="{{ $rombel->academic_year_id }}"
                                @selected((string) old('rombel_id', $content->rombel_id) === (string) $rombel->id)
                            >
                                {{ $rombel->name }} · {{ $rombel->academicYear->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('rombel_id')<small class="field-error">{{ $message }}</small>@enderror
                </label>
            @endunless
            @if ($type === 'kokurikuler_materi')
            <label class="form-field form-field--full">
                <span>Link Google Drive <b>*</b></span>
                <input type="url" name="external_url" value="{{ old('external_url', $content->external_url) }}" placeholder="https://drive.google.com/..." maxlength="2048" required>
                @if ($content->exists)
                    <small>Kosongkan isian hanya jika ingin mengganti link — link wajib diisi.</small>
                @endif
                @error('external_url')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            @else
            <label class="form-field form-field--full">
                <span>{{ $content->exists ? 'Ganti berkas' : 'Berkas' }} @unless ($content->exists)<b>*</b>@endunless</span>
                <input type="file" name="file" accept=".pdf,.docx,.pptx" @required(! $content->exists)>
                @if ($content->exists)
                    <small>Berkas saat ini: {{ $content->original_file_name }}. Kosongkan jika tidak ingin mengganti.</small>
                @endif
                @error('file')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            @endif

            @if ($type === 'soal')
                <label class="form-field form-field--full">
                    <span>Kunci jawaban (khusus admin)</span>
                    <input type="file" name="answer_key" accept=".pdf,.docx,.pptx">
                    @if ($content->answer_key_path)
                        <small>Berkas saat ini: {{ $content->answer_key_original_file_name }}.</small>
                        <span class="checkbox-field">
                            <input type="checkbox" name="remove_answer_key" value="1" @checked(old('remove_answer_key'))>
                            Hapus kunci jawaban saat menyimpan
                        </span>
                    @endif
                    <small>Opsional. Format PDF, DOCX, atau PPTX; maksimal 50 MB.</small>
                    @error('answer_key')<small class="field-error">{{ $message }}</small>@enderror
                </label>
            @endif
        </div>

        <div class="form-actions">
            <a class="button button--soft" href="{{ route('admin.content.index', $type) }}">Batal</a>
            <button class="button button--primary" type="submit">{{ $content->exists ? 'Simpan perubahan' : 'Terbitkan '.$label }}</button>
        </div>
    </form>
@endsection
