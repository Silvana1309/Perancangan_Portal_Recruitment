@extends('layouts.app')

@section('title', 'Buat Kata Sandi Baru — Space & Shapes')

@section('content')
    <section class="auth-section container">
        <div class="auth-card">
            <a href="{{ route('vacancies.index') }}" class="auth-logo">
                <img src="{{ asset('images/space-and-shapes-logo.png') }}" alt="Space & Shapes">
            </a>
            <span class="eyebrow eyebrow-dark">ATUR ULANG KATA SANDI</span>
            <h1>Buat kata sandi baru</h1>
            <p>Gunakan minimal 8 karakter yang belum pernah kamu pakai di sini.</p>
            @if ($errors->any())
                <div class="alert-error" role="alert">{{ $errors->first() }}</div>
            @endif
            <form data-submit-once class="application-form" method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="username" required>
                <label for="password">Kata sandi baru (minimal 8 karakter)</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required autofocus>
                <label for="password_confirmation">Ulangi kata sandi baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                <button class="button button-primary button-full" type="submit">Simpan kata sandi <span aria-hidden="true">→</span></button>
            </form>
            <p class="auth-switch"><a href="{{ route('password.request') }}">Minta link baru</a></p>
        </div>
    </section>
@endsection
