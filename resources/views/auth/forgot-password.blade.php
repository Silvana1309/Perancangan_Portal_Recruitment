@extends('layouts.app')

@section('title', 'Lupa Kata Sandi — Space & Shapes')

@section('content')
    <section class="auth-section container">
        <div class="auth-card">
            <a href="{{ route('vacancies.index') }}" class="auth-logo">
                <img src="{{ asset('images/space-and-shapes-logo.png') }}" alt="Space & Shapes">
            </a>
            <span class="eyebrow eyebrow-dark">LUPA KATA SANDI</span>
            <h1>Atur ulang kata sandi</h1>
            <p>Masukkan email akun pelamarmu. Kami akan mengirim link untuk membuat kata sandi baru.</p>
            @if (session('success'))
                <div class="alert-success" role="status">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert-error" role="alert">{{ $errors->first() }}</div>
            @endif
            <form data-submit-once class="application-form" method="POST" action="{{ route('password.email') }}">
                @csrf
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', request()->query('email')) }}" autocomplete="email" required autofocus>
                <button class="button button-primary button-full" type="submit">Kirim link atur ulang <span aria-hidden="true">→</span></button>
            </form>
            <p class="auth-switch">Sudah ingat kata sandi? <a href="{{ route('login') }}">Kembali masuk</a></p>
        </div>
    </section>
@endsection
