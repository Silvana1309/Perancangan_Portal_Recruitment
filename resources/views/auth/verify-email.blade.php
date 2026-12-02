@extends('layouts.app')

@section('title', 'Verifikasi email — Space & Shapes')

@section('content')
    <section class="auth-section container">
        <div class="auth-card">
            <a href="{{ route('vacancies.index') }}" class="auth-logo">
                <img src="{{ asset('images/space-and-shapes-logo.png') }}" alt="Space & Shapes">
            </a>
            <span class="eyebrow eyebrow-dark">SATU LANGKAH LAGI</span>
            <h1>Verifikasi emailmu</h1>
            <p>Kami mengirim kode 6 angka ke <strong>{{ auth()->user()->email }}</strong>. Masukkan kodenya di bawah sebelum melamar, supaya notifikasi seleksi pasti sampai ke email milikmu. Kode berlaku {{ $minutes }} menit. Cek juga folder Spam.</p>
            @if (session('success'))
                <div class="alert-success" role="status">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert-error" role="alert">{{ $errors->first() }}</div>
            @endif
            <form data-submit-once class="application-form" method="POST" action="{{ route('verification.verify') }}">
                @csrf
                <label for="code">Kode verifikasi</label>
                <input id="code" name="code" class="otp-input" type="text" inputmode="numeric" autocomplete="one-time-code"
                       pattern="[0-9 ]{6,7}" maxlength="7" placeholder="123456" required autofocus>
                <button class="button button-primary button-full" type="submit">Verifikasi email <span aria-hidden="true">→</span></button>
            </form>
            <form data-submit-once method="POST" action="{{ route('verification.send') }}" class="otp-resend">
                @csrf
                <button type="submit" class="link-button" @disabled($resendIn > 0)>
                    {{ $resendIn > 0 ? "Belum menerima kode? Kirim ulang (tunggu {$resendIn} detik)" : 'Belum menerima kode? Kirim ulang' }}
                </button>
            </form>
            <form class="auth-switch" action="{{ route('logout') }}" method="POST">@csrf Salah email? <button class="link-button" type="submit">Keluar dan daftar ulang</button></form>
        </div>
    </section>
@endsection
