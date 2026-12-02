@extends('layouts.app')

@section('title', 'Daftar sebagai Pelamar — Space & Shapes')

@section('content')
    <section class="auth-section container">
        <div class="auth-card">
            <a href="{{ route('vacancies.index') }}" class="auth-logo">
                <img src="{{ asset('images/space-and-shapes-logo.png') }}" alt="Space & Shapes">
            </a>
            <span class="eyebrow eyebrow-dark">MULAI PERJALANAN KARIERMU</span>
            <h1>Buat akun pelamar</h1>
            <p>Daftar untuk melamar posisi dan mengikuti perkembangan seleksimu.</p>
            @if ($errors->any())
                <div class="alert-error" role="alert">{{ $errors->first() }}</div>
            @endif
            <form data-submit-once class="application-form" method="POST" action="{{ route('register.store') }}">
                @csrf
                <label for="name">Nama lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required>
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" placeholder="nama@gmail.com" aria-describedby="email-hint" required>
                <small id="email-hint" class="field-hint">Gunakan email aktif milikmu. Kode verifikasi 6 angka akan dikirim ke email ini.</small>
                <label for="password">Kata sandi (minimal 8 karakter)</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required>
                <label for="password_confirmation">Ulangi kata sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                <button class="button button-primary button-full" type="submit">Buat akun <span aria-hidden="true">→</span></button>
            </form>
            <p class="auth-switch">Sudah terdaftar? <a href="{{ route('login') }}">Masuk</a></p>
        </div>
    </section>
@endsection
