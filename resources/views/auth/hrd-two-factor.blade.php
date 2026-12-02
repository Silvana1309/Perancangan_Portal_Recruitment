<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>Verifikasi Login HRD — Space & Shapes</title>
    <link rel="icon" type="image/png" href="{{ asset('images/space-and-shapes-logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="hrd-body hrd-auth">
    <main class="auth-card hrd-auth-card">
        <div class="hrd-brand">
            <img src="{{ asset('images/space-and-shapes-logo.png') }}" alt="Space &amp; Shapes">
            <small>TALENT ACQUISITION</small>
        </div>
        <span class="eyebrow eyebrow-dark">VERIFIKASI 2 LANGKAH</span>
        <h1>Masukkan kode dari email</h1>
        <p>Kami mengirim kode 6 angka ke <strong>{{ $maskedEmail }}</strong>. Kode berlaku {{ $minutes }} menit. Cek juga folder Spam.</p>
        @if (session('success'))
            <div class="alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert-error" role="alert">{{ $errors->first() }}</div>
        @endif
        <form data-submit-once class="application-form" method="POST" action="{{ route('hrd.two-factor.verify') }}">
            @csrf
            <label for="code">Kode verifikasi</label>
            <input id="code" name="code" class="otp-input" type="text" inputmode="numeric" autocomplete="one-time-code"
                   pattern="[0-9 ]{6,7}" maxlength="7" placeholder="123456" required autofocus>
            <button class="button button-primary button-full" type="submit">Verifikasi &amp; masuk <span aria-hidden="true">→</span></button>
        </form>
        <form data-submit-once method="POST" action="{{ route('hrd.two-factor.resend') }}" class="otp-resend">
            @csrf
            <button type="submit" class="link-button" @disabled($resendIn > 0)>
                {{ $resendIn > 0 ? "Kirim ulang kode (tunggu {$resendIn} detik)" : 'Kirim ulang kode' }}
            </button>
        </form>
        <p class="auth-switch"><a href="{{ route('hrd.login') }}">← Kembali ke halaman masuk</a></p>
    </main>
</body>
</html>
