@extends('layouts.student')

@section('title', '  Matematika Bersama Bu Irma')

@section('content')
    <section class="hero" data-hero-carousel role="region" aria-roledescription="carousel" aria-label="Sorotan matematika">
        <article class="hero-slide is-active hero-slide--materi" data-hero-slide role="group" aria-roledescription="slide" aria-label="Sorotan 1 dari 3" aria-hidden="false">
            <div class="hero-copy">
                <p class="eyebrow">Matematika · SMK Wikrama Bogor</p>
                <h1>Belajar matematika<br><span>lebih terarah.</span></h1>
                <p class="hero-description">Temukan materi, LKPD, dan soal dari Bu Irma dalam satu ruang belajar.</p>
                <div class="hero-actions">
                    <a class="button button--primary" href="{{ route('student.materials') }}">Jelajahi materi <span aria-hidden="true">→</span></a>
                </div>
            </div>
            <div class="hero-art" aria-hidden="true">
                <div class="math-card math-card--one">f(x) = ?</div>
                <div class="math-card math-card--two">∑ x²</div>
                <div class="math-orbit"></div>
                <div class="math-sparkle">✳</div>
                <div class="math-dot"></div>
            </div>
        </article>
        <article class="hero-slide hero-slide--konsep" data-hero-slide role="group" aria-roledescription="slide" aria-label="Sorotan 2 dari 3" aria-hidden="true" inert>
            <div class="hero-copy">
                <p class="eyebrow">Pahami langkahnya</p>
                <h1>Pahami konsep<br><span>matematika.</span></h1>
                <p class="hero-description">Materi singkat untuk membantumu memahami matematika langkah demi langkah.</p>
                <div class="hero-actions">
                    <a class="button button--primary" href="{{ route('student.materials') }}">Lihat materi <span aria-hidden="true">→</span></a>
                </div>
            </div>
            <div class="hero-art" aria-hidden="true">
                <div class="math-card math-card--one">x + y = ?</div>
                <div class="math-card math-card--two">√x</div>
                <div class="math-orbit"></div>
                <div class="math-sparkle">✳</div>
                <div class="math-dot"></div>
            </div>
        </article>
        <article class="hero-slide hero-slide--latihan" data-hero-slide role="group" aria-roledescription="slide" aria-label="Sorotan 3 dari 3" aria-hidden="true" inert>
            <div class="hero-copy">
                <p class="eyebrow">Latihan jadi lebih seru</p>
                <h1>Ayo berlatih<br><span>matematika!</span></h1>
                <p class="hero-description">Asah pemahaman dengan LKPD dan soal latihan matematika.</p>
                <div class="hero-actions">
                    <a class="button button--primary" href="{{ route('student.assignments') }}">Mulai latihan <span aria-hidden="true">→</span></a>
                </div>
            </div>
            <div class="hero-art" aria-hidden="true">
                <div class="math-card math-card--one">a² + b²</div>
                <div class="math-card math-card--two">πr²</div>
                <div class="math-orbit"></div>
                <div class="math-sparkle">✳</div>
                <div class="math-dot"></div>
            </div>
        </article>
        <div class="hero-controls" role="group" aria-label="Kontrol banner">
            <button class="hero-control" type="button" data-hero-previous aria-label="Banner sebelumnya">←</button>
            <div class="hero-indicators" role="group" aria-label="Pilih banner">
                <button class="hero-indicator" type="button" data-hero-index="0" aria-label="Tampilkan banner 1" aria-current="true"></button>
                <button class="hero-indicator" type="button" data-hero-index="1" aria-label="Tampilkan banner 2"></button>
                <button class="hero-indicator" type="button" data-hero-index="2" aria-label="Tampilkan banner 3"></button>
            </div>
            <button class="hero-control" type="button" data-hero-next aria-label="Banner berikutnya">→</button>
        </div>
    </section>

    <section class="portal-section">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Ruang belajar</p>
                <h2>Mulai dari yang kamu butuhkan</h2>
            </div>
        </div>
        <div class="feature-grid">
            <a class="feature-card feature-card--lavender" href="{{ route('student.materials') }}">
                <span class="feature-icon" aria-hidden="true">▤</span>
                <span class="feature-title">Materi</span>
                <span class="feature-description">Pelajari materi dan sumber pembelajaran.</span>
                <span class="feature-arrow" aria-hidden="true">↗</span>
            </a>
            <a class="feature-card feature-card--peach" href="{{ route('student.assignments') }}">
                <span class="feature-icon" aria-hidden="true">▧</span>
                <span class="feature-title">Tugas</span>
                <span class="feature-description">Pilih LKPD atau soal latihan yang ingin dibuka.</span>
                <span class="feature-arrow" aria-hidden="true">↗</span>
            </a>
            <a class="feature-card feature-card--blue" href="{{ route('student.videos') }}">
                <span class="feature-icon" aria-hidden="true">▶</span>
                <span class="feature-title">Video</span>
                <span class="feature-description">Tonton video pembelajaran yang diunggah Bu Irma.</span>
                <span class="feature-arrow" aria-hidden="true">↗</span>
            </a>
        </div>
    </section>

    @if ($featuredContent->isNotEmpty())
        <section class="portal-section">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">Baru ditambahkan</p>
                    <h2>Materi terbaru</h2>
                </div>
            </div>
            <div class="resource-grid">
                @foreach ($featuredContent as $content)
                    <article class="resource-card">
                        <span class="content-badge">{{ strtoupper($content->type) }}</span>
                        <h3>{{ $content->title }}</h3>
                        <p>{{ $content->description ?: 'Berkas pembelajaran dari Bu Irma.' }}</p>
                        <div class="resource-card-actions">
                            @if ($content->supportsPreview())
                                <a class="button button--primary" href="{{ route('student.files.preview', $content) }}" target="_blank" rel="noopener">
                                    Buka berkas <span aria-hidden="true">↗</span>
                                </a>
                            @endif
                            <a class="button button--soft" href="{{ route('student.files.show', $content) }}">
                                Unduh berkas <span aria-hidden="true">↓</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
@endsection