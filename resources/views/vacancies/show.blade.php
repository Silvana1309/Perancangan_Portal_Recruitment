@extends('layouts.app')

@section('title', $vacancy->title . ' — Space & Shapes')

@section('content')
    <section class="detail-hero">
        <div class="container">
            <a class="back-link" href="{{ route('vacancies.index') }}">← Kembali ke lowongan</a>
            <div class="detail-heading">
                <div class="company-mark company-mark-large">{{ strtoupper(mb_substr($vacancy->department, 0, 1)) }}</div>
                <div>
                    <span class="eyebrow eyebrow-dark">{{ $vacancy->department }}</span>
                    <h1>{{ $vacancy->title }}</h1>
                    <div class="job-meta detail-meta">
                        <span>⌖ {{ $vacancy->location }}</span>
                        <span>{{ $vacancy->workplace }}</span>
                        <span>{{ $vacancy->employment_type }}</span>
                    </div>
                </div>
            </div>
            <div class="detail-summary">
                <div><span>Lokasi</span><strong>{{ $vacancy->location }}</strong></div>
                <div><span>Tipe pekerjaan</span><strong>{{ $vacancy->employment_type }}</strong></div>
                <div><span>Sistem kerja</span><strong>{{ $vacancy->workplace }}</strong></div>
                @if ($vacancy->salary_range)
                    <div><span>Kisaran gaji</span><strong>{{ $vacancy->salary_range }}</strong></div>
                @endif
            </div>
        </div>
    </section>

    <section class="container detail-layout">
        <article class="detail-content">
            <h2>Tentang posisi ini</h2>
            <p>{{ $vacancy->description }}</p>
            <h2>Apa yang kami cari</h2>
            <ul class="requirements-list">
                @foreach ($vacancy->requirements as $requirement)
                    <li>{{ $requirement }}</li>
                @endforeach
            </ul>
            @if ($vacancy->closes_at)
                <p class="closing-date">Batas lamaran: {{ $vacancy->closes_at->translatedFormat('d F Y') }}</p>
            @endif
        </article>

        <aside class="application-card" id="lamar">
            <span class="eyebrow eyebrow-dark">TERTARIK BERGABUNG?</span>
            <h2>Kirim lamaranmu</h2>
            <p>Lengkapi data di bawah ini. Tim kami akan menghubungimu jika profilmu sesuai.</p>
            @if (session('success'))
                <div class="alert-success" role="status">{{ session('success') }}</div>
            @elseif (! auth()->check())
                <p>Masuk atau buat akun pelamar untuk mengirim lamaran dan memantau proses seleksi.</p>
                <a class="button button-primary button-full" href="{{ route('login', ['redirect' => route('vacancies.show', $vacancy)]) }}">Masuk untuk melamar <span aria-hidden="true">→</span></a>
                <a class="register-inline" href="{{ route('register') }}">Belum punya akun? Daftar di sini</a>
            @elseif (auth()->user()->role !== 'applicant')
                <p>Masuk sebagai pelamar untuk mengirim lamaran pekerjaan.</p>
            @elseif ($vacancy->applications()->where('user_id', auth()->id())->exists())
                <div class="alert-success" role="status">Kamu sudah melamar posisi ini. <a href="{{ route('applications.index') }}">Lihat status lamaranmu →</a></div>
            @else
                <form action="{{ route('applications.store', $vacancy) }}" method="POST" enctype="multipart/form-data" class="application-form">
                    @csrf
                    <div class="candidate-identity"><strong>{{ auth()->user()->name }}</strong><span>{{ auth()->user()->email }}</span></div>

                    <label for="phone">Nomor telepon</label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone', auth()->user()->phone) }}" autocomplete="tel" required>
                    @error('phone') <span class="field-error">{{ $message }}</span> @enderror

                    <label for="resume">CV (PDF, DOCX · maks. 5 MB)</label>
                    <input id="resume" name="resume" type="file" accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required>
                    @error('resume') <span class="field-error">{{ $message }}</span> @enderror

                    <label for="cover_letter">Pesan untuk tim <span class="label-optional">(opsional)</span></label>
                    <textarea id="cover_letter" name="cover_letter" rows="4" maxlength="3000">{{ old('cover_letter') }}</textarea>
                    @error('cover_letter') <span class="field-error">{{ $message }}</span> @enderror

                    <button class="button button-primary button-full" type="submit">Kirim lamaran <span aria-hidden="true">→</span></button>
                    <small class="form-note">Data dan CV digunakan untuk proses rekrutmen. CV Anda akan dianalisis otomatis menggunakan Google Gemini untuk membantu tim HRD; keputusan seleksi tetap dibuat oleh HRD.</small>
                </form>
            @endif
        </aside>
    </section>
@endsection
