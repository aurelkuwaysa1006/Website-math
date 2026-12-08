@extends('layouts.student')

@section('title', 'Video Pembelajaran - Belajar Matematika')

@section('content')
    <section class="listing-page">
        <div class="page-heading">
            <div>
                <p class="eyebrow">Galeri video</p>
                <h1>Video Pembelajaran</h1>
                <p class="page-description">Tonton video pembelajaran yang diunggah Bu Irma.</p>
            </div>
        </div>

        @if ($videos->isNotEmpty())
            <div class="assessment-grid">
                @foreach ($videos as $video)
                    <article class="assessment-card">
                        <span class="assessment-type">Video</span>
                        <h2>{{ $video->title }}</h2>
                        <p>{{ $video->description ?: 'Video pembelajaran dari Bu Irma.' }}</p>
                        <a class="button button--primary button--wide" href="{{ route('student.videos.show', $video) }}">Tonton video</a>
                    </article>
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $videos->links() }}</div>
        @else
            <div class="empty-state">
                <span class="empty-state-icon" aria-hidden="true">▶</span>
                <h2>Belum ada video</h2>
                <p>Video pembelajaran akan tampil di halaman ini.</p>
            </div>
        @endif
    </section>
@endsection
