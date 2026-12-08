@extends('layouts.student')

@section('title', $video->title.' - Belajar Matematika')

@section('content')
    <section class="listing-page">
        <div class="page-heading">
            <div>
                <p class="eyebrow">Galeri video</p>
                <h1>{{ $video->title }}</h1>
                @if ($video->description)
                    <p class="page-description">{{ $video->description }}</p>
                @endif
            </div>
            <a class="button button--soft" href="{{ route('student.videos') }}">Kembali ke galeri</a>
        </div>

        <div class="video-frame">
            <video controls preload="metadata" src="{{ route('student.videos.stream', $video) }}"></video>
        </div>
        <p class="page-description">
            Diunggah {{ $video->created_at->translatedFormat('d M Y') }} ·
            {{ number_format($video->file_size / 1048576, 1) }} MB
        </p>
    </section>
@endsection
