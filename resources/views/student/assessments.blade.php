@extends('layouts.student')

@section('title', 'Penilaian - Belajar Matematika')

@section('content')
    <section class="listing-page">
        <div class="page-heading">
            <div>
                <p class="eyebrow">Jadwal dan informasi</p>
                <h1>Penilaian</h1>
                <p class="page-description">Pilih penilaian yang sedang dibuka. Jawaban dikerjakan melalui Google Form.</p>
            </div>
        </div>

        <form class="filter-panel filter-panel--compact" method="GET" action="{{ route('student.assessments') }}">
            <label>
                <span class="sr-only">Jenis penilaian</span>
                <select name="type">
                    <option value="">Semua jenis</option>
                    <option value="remedial" @selected(request('type') === 'remedial')>Remedial</option>
                    <option value="diagnostic" @selected(request('type') === 'diagnostic')>Asesmen Diagnostik</option>
                    <option value="quiz" @selected(request('type') === 'quiz')>Kuis</option>
                </select>
            </label>
            <button class="button button--soft" type="submit">Terapkan filter</button>
        </form>

        @if ($assessments->isNotEmpty())
            <div class="assessment-grid">
                @foreach ($assessments as $assessment)
                    @php($isOpen = $assessment->isOpen())
                    <article class="assessment-card">
                        <span class="assessment-type">{{ ['remedial' => 'Remedial', 'diagnostic' => 'Asesmen Diagnostik', 'quiz' => 'Kuis'][$assessment->type] }}</span>
                        <h2>{{ $assessment->title }}</h2>
                        <p>{{ $assessment->description ?: 'Ikuti penilaian sesuai jadwal yang ditentukan.' }}</p>
                        <div class="assessment-schedule">
                            <span>Dibuka {{ $assessment->opens_at->format('d M Y, H:i') }}</span>
                            <span>Ditutup {{ $assessment->closes_at->format('d M Y, H:i') }}</span>
                        </div>
                        @if ($isOpen)
                            <a class="button button--primary button--wide" href="{{ $assessment->google_form_url }}" target="_blank" rel="noopener noreferrer">Mulai penilaian <span aria-hidden="true">↗</span></a>
                        @else
                            <span class="button button--disabled button--wide">
                                {{ now()->lt($assessment->opens_at) ? 'Belum dibuka' : 'Penilaian ditutup' }}
                            </span>
                        @endif
                    </article>
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $assessments->links() }}</div>
        @else
            <div class="empty-state">
                <span class="empty-state-icon" aria-hidden="true">✓</span>
                <h2>Belum ada penilaian</h2>
                <p>Informasi penilaian akan tampil di halaman ini.</p>
            </div>
        @endif
    </section>
@endsection
