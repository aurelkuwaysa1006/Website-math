@extends('layouts.student')

@section('title', 'Tugas - Belajar Matematika')

@section('content')
    <section class="listing-page">
        <div class="page-heading">
            <p class="eyebrow">Ruang tugas</p>
            <h1>Tugas</h1>
            <p class="page-description">Pilih jenis tugas yang ingin kamu buka.</p>
        </div>

        <div class="task-category-grid">
            <a class="feature-card feature-card--peach" href="{{ route('student.assignments.contents', 'lkpd') }}">
                <span class="feature-icon" aria-hidden="true">▧</span>
                <span class="feature-title">LKPD</span>
                <span class="feature-description">Buka lembar kerja yang disediakan Bu Irma.</span>
                <span class="feature-arrow" aria-hidden="true">↗</span>
            </a>
            <a class="feature-card feature-card--blue" href="{{ route('student.assignments.contents', 'soal') }}">
                <span class="feature-icon" aria-hidden="true">⌗</span>
                <span class="feature-title">Soal</span>
                <span class="feature-description">Lihat dan unduh soal latihan matematika.</span>
                <span class="feature-arrow" aria-hidden="true">↗</span>
            </a>
        </div>
    </section>
@endsection
