@extends('layouts.app')

@section('title', 'Verifikasi email — Space & Shapes')

@section('content')
    <section class="auth-section container">
        <div class="auth-card">
            <a href="{{ route('vacancies.index') }}" class="auth-logo">
                <img src="{{ asset('images/space-and-shapes-logo.png') }}" alt="Space & Shapes">
            </a>
            <span class="eyebrow eyebrow-dark">SATU LANGKAH LAGI</span>
            <h1>Verifikasi email Anda</h1>
            <p>Kami mengirim link verifikasi ke <strong>{{ auth()->user()->email }}</strong>. Klik link tersebut sebelum melamar, supaya notifikasi seleksi pasti sampai ke email milik Anda. Cek juga folder Spam.</p>
            @if (session('success'))
                <div class="alert-success" role="status">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert-error" role="alert">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button class="button button-primary button-full" type="submit">Kirim ulang link verifikasi</button>
            </form>
            <form class="auth-switch" action="{{ route('logout') }}" method="POST">@csrf Salah email? <button class="link-button" type="submit">Keluar dan daftar ulang</button></form>
        </div>
    </section>
@endsection
