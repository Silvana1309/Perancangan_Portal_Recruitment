@extends('layouts.app')

@section('title', 'Space & Shapes — Temukan pekerjaan yang berarti')

@section('content')
    <section class="hero">
        <div class="container hero-content">
            <span class="eyebrow"><span class="eyebrow-dot"></span> LANGKAH BARU DIMULAI DI SINI</span>
            <h1>Kerja yang baik,<br><span>hidup yang berarti.</span></h1>
            <p>Temukan pekerjaan yang sesuai dengan potensimu. Mari tumbuh dan ciptakan dampak bersama.</p>
            <a class="button button-light" href="#lowongan">Jelajahi lowongan <span aria-hidden="true">↓</span></a>
            <div class="hero-stats">
                <div><strong>{{ $vacancies->total() }}<span>+</span></strong><small>Posisi terbuka</small></div>
                <div><strong>Space<span>&</span></strong><small>Shapes</small></div>
                <div><strong>01<span>—</span></strong><small>Langkah awal kariermu</small></div>
            </div>
            <div class="hero-decoration decoration-one"></div>
            <div class="hero-decoration decoration-two"></div>
        </div>
    </section>

    <section class="jobs-section container" id="lowongan">
        <div class="section-heading">
            <div>
                <span class="eyebrow eyebrow-dark">TEMUKAN PERANMU</span>
                <h2>Lowongan terbaru</h2>
                <p>Kesempatan baru untuk membawa kariermu ke level berikutnya.</p>
            </div>
            <span class="open-count">{{ $vacancies->total() }} posisi tersedia <span aria-hidden="true">↗</span></span>
        </div>

        <form class="search-panel" action="{{ route('vacancies.index') }}" method="GET">
            <label class="search-field">
                <span class="field-icon" aria-hidden="true">⌕</span>
                <span class="visually-hidden">Posisi</span>
                <select name="position">
                    <option value="">Semua posisi</option>
                    @foreach ($positions as $position)
                        <option value="{{ $position }}" @selected(($filters['position'] ?? '') === $position)>{{ $position }}</option>
                    @endforeach
                </select>
            </label>
            <label class="search-field search-location">
                <span class="field-icon" aria-hidden="true">⌖</span>
                <span class="visually-hidden">Lokasi</span>
                <select name="location">
                    <option value="">Semua lokasi</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location }}" @selected(($filters['location'] ?? '') === $location)>{{ $location }}</option>
                    @endforeach
                </select>
            </label>
            <label class="visually-hidden" for="department">Departemen</label>
            <select id="department" name="department">
                <option value="">Semua departemen</option>
                @foreach ($departments as $department)
                    <option value="{{ $department }}" @selected(($filters['department'] ?? '') === $department)>{{ $department }}</option>
                @endforeach
            </select>
            <label class="visually-hidden" for="employment_type">Jenis pekerjaan</label>
            <select id="employment_type" name="employment_type">
                <option value="">Semua jenis</option>
                @foreach ($employmentTypes as $type)
                    <option value="{{ $type }}" @selected(($filters['employment_type'] ?? '') === $type)>{{ $type }}</option>
                @endforeach
            </select>
            <label class="visually-hidden" for="workplace">Sistem kerja</label>
            <select id="workplace" name="workplace">
                <option value="">Semua sistem kerja</option>
                @foreach ($workplaces as $workplace)
                    <option value="{{ $workplace }}" @selected(($filters['workplace'] ?? '') === $workplace)>{{ $workplace }}</option>
                @endforeach
            </select>
            <button class="button button-primary search-button" type="submit">Cari pekerjaan <span aria-hidden="true">→</span></button>
        </form>

        @if (session('success'))
            <div class="alert-success" role="status">{{ session('success') }}</div>
        @endif

        <div class="job-list">
            @forelse ($vacancies as $vacancy)
                <article class="job-card">
                    <div class="company-mark">{{ strtoupper(mb_substr($vacancy->department, 0, 1)) }}</div>
                    <div class="job-main">
                        <div class="job-title-row">
                            <h3><a href="{{ route('vacancies.show', $vacancy) }}">{{ $vacancy->title }}</a></h3>
                            <span class="job-type">{{ $vacancy->employment_type }}</span>
                        </div>
                        <p class="job-department">{{ $vacancy->department }} <span>·</span> {{ $vacancy->workplace }}</p>
                        <div class="job-meta">
                            <span><span aria-hidden="true">⌖</span> {{ $vacancy->location }}</span>
                            @if ($vacancy->salary_range)
                                <span><span aria-hidden="true">↗</span> {{ $vacancy->salary_range }}</span>
                            @endif
                        </div>
                    </div>
                    <a class="job-arrow" href="{{ route('vacancies.show', $vacancy) }}" aria-label="Lihat {{ $vacancy->title }}">↗</a>
                </article>
            @empty
                <div class="empty-state">
                    <span aria-hidden="true">⌕</span>
                    <h3>Belum ada lowongan yang cocok</h3>
                    <p>Coba ubah kata kunci atau filter pencarianmu.</p>
                    <a class="button button-outline" href="{{ route('vacancies.index') }}">Hapus filter</a>
                </div>
            @endforelse
        </div>

        <div class="pagination-wrap">{{ $vacancies->links() }}</div>
    </section>

    <section class="banner-section container">
        <div class="banner-card">
            <div>
                <span class="eyebrow eyebrow-dark">BELUM MENEMUKAN YANG COCOK?</span>
                <h2>Kesempatan berikutnya<br>mungkin untukmu.</h2>
                <p>Lowongan baru ditambahkan secara berkala. Pantau terus halaman ini!</p>
            </div>
            <a class="button button-primary" href="#lowongan">Lihat semua posisi <span aria-hidden="true">→</span></a>
            <div class="banner-sparkle" aria-hidden="true">✳</div>
        </div>
    </section>
@endsection
