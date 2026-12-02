<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>Masuk HRD — Space & Shapes</title>
    <link rel="icon" type="image/png" href="{{ asset('images/space-and-shapes-logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="hrd-body hrd-auth">
    <main class="auth-card hrd-auth-card">
        <div class="hrd-brand">
            <img src="{{ asset('images/space-and-shapes-logo.png') }}" alt="Space &amp; Shapes">
            <small>TALENT ACQUISITION</small>
        </div>
        <span class="eyebrow eyebrow-dark">DASHBOARD HRD</span>
        <h1>Masuk tim HRD</h1>
        <p>Khusus akun HRD. Pelamar silakan masuk melalui portal karier.@if (config('app.hrd_two_factor')) Setelah kata sandi benar, kami mengirim kode verifikasi ke email Anda.@endif</p>
        @if (session('success'))
            <div class="alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert-error" role="alert">{{ $errors->first() }}</div>
        @endif
        <form data-submit-once class="application-form" method="POST" action="{{ route('hrd.login.store') }}">
            @csrf
            <label for="email">Email HRD</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            <label for="password">Kata sandi</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <label class="remember-label"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
            <button class="button button-primary button-full" type="submit">Masuk ke dashboard <span aria-hidden="true">→</span></button>
        </form>
        <p class="auth-switch"><a href="{{ config('app.url') }}">← Kembali ke portal karier</a></p>
    </main>
</body>
</html>
