@extends('layouts.app')

@section('title', 'Masuk — Space & Shapes')

@section('content')
    <section class="auth-section container">
        <div class="auth-card">
            <a href="{{ route('vacancies.index') }}" class="auth-logo">
                <img src="{{ asset('images/space-and-shapes-logo.png') }}" alt="Space & Shapes">
            </a>
            <span class="eyebrow eyebrow-dark">SELAMAT DATANG KEMBALI</span>
            <h1>Masuk ke akunmu</h1>
            <p>Masuk sebagai pelamar untuk melamar lowongan dan memantau status lamaranmu.</p>
            @if (session('success'))
                <div class="alert-success" role="status">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert-error" role="alert">
                    {{ $errors->first() }}
                    @if (session('show_reset_hint'))
                        <br>Lupa kata sandi? <a href="{{ route('password.request', ['email' => old('email')]) }}">Atur ulang di sini</a>. Belum punya akun? <a href="{{ route('register') }}">Daftar dulu</a>.
                    @endif
                </div>
            @endif
            <form data-submit-once class="application-form" method="POST" action="{{ route('login.store') }}">
                @csrf
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                <label for="password">Kata sandi</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                <div class="login-options">
                    <label class="remember-label"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
                    <a href="{{ route('password.request') }}">Lupa kata sandi?</a>
                </div>
                <button class="button button-primary button-full" type="submit">Masuk <span aria-hidden="true">→</span></button>
            </form>
            <p class="auth-switch">Belum punya akun pelamar? <a href="{{ route('register') }}">Daftar sekarang</a></p>
        </div>
    </section>
@endsection
