@extends('layouts.app')

@section('title', 'Profil Saya — Space & Shapes')

@section('content')
    <section class="candidate-page container">
        <span class="eyebrow eyebrow-dark">PROFIL PELAMAR</span>
        <div class="candidate-heading">
            <div>
                <h1>{{ $user->nama }}</h1>
                <p>Cek dan perbarui data akunmu. Data ini hanya terlihat olehmu dan tim HRD saat kamu melamar.</p>
            </div>
            <a class="button button-primary" href="{{ route('applications.index') }}">Lamaran saya <span aria-hidden="true">→</span></a>
        </div>
        @if (session('success'))
            <div class="alert-success" role="status">{{ session('success') }}</div>
        @endif

        <div class="profile-grid">
            <aside class="candidate-content-card">
                <h2>Ringkasan akun</h2>
                <div class="candidate-info-row"><span>Email</span><strong>{{ $user->email }}</strong></div>
                <div class="candidate-info-row"><span>Status email</span><strong class="{{ $user->hasVerifiedEmail() ? 'evidence-found' : 'evidence-missing' }}">{{ $user->hasVerifiedEmail() ? '✓ Terverifikasi' : 'Belum terverifikasi' }}</strong></div>
                <div class="candidate-info-row"><span>Nomor telepon</span><strong>{{ $user->no_telepon ?: 'Belum diisi' }}</strong></div>
                <div class="candidate-info-row"><span>Domisili</span><strong>{{ $user->domisili ?: 'Belum diisi' }}</strong></div>
                <div class="candidate-info-row"><span>Portofolio / LinkedIn</span><strong>@if ($user->url_portofolio)<a href="{{ $user->url_portofolio }}" target="_blank" rel="noopener noreferrer">{{ $user->url_portofolio }}</a>@else Belum diisi @endif</strong></div>
                <div class="candidate-info-row"><span>Lamaran</span><strong>{{ $applicationCount }} terkirim · {{ $activeApplicationCount }} masih diproses</strong></div>
                <div class="candidate-info-row"><span>Bergabung sejak</span><strong>{{ $user->dibuat_pada->translatedFormat('d F Y') }}</strong></div>
                @unless ($user->hasVerifiedEmail())
                    <a class="button button-primary button-full" href="{{ route('verification.notice') }}">Verifikasi email</a>
                @endunless
            </aside>

            <div class="profile-forms">
                <section class="candidate-content-card">
                    <h2>Ubah profil</h2>
                    <form data-submit-once action="{{ route('profile.update') }}" method="POST" class="application-form">
                        @csrf
                        @method('PUT')
                        <label for="name">Nama lengkap</label>
                        <input id="name" name="name" value="{{ old('name', $user->nama) }}" autocomplete="name" required maxlength="150">
                        @error('name') <span class="field-error">{{ $message }}</span> @enderror

                        <label for="phone">Nomor telepon <span class="label-optional">(dipakai otomatis saat melamar)</span></label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->no_telepon) }}" autocomplete="tel" maxlength="30">
                        @error('phone') <span class="field-error">{{ $message }}</span> @enderror

                        <label for="city">Domisili <span class="label-optional">(opsional)</span></label>
                        <input id="city" name="city" value="{{ old('city', $user->domisili) }}" autocomplete="address-level2" maxlength="100">
                        @error('city') <span class="field-error">{{ $message }}</span> @enderror

                        <label for="portfolio_url">Portofolio / LinkedIn <span class="label-optional">(opsional)</span></label>
                        <input id="portfolio_url" name="portfolio_url" type="url" value="{{ old('portfolio_url', $user->url_portofolio) }}" placeholder="https://" maxlength="255">
                        @error('portfolio_url') <span class="field-error">{{ $message }}</span> @enderror

                        <button class="button button-primary button-full" type="submit">Simpan profil</button>
                        <small class="form-note">Email tidak dapat diubah dari sini karena dipakai untuk login dan notifikasi seleksi.</small>
                    </form>
                </section>

                <section class="candidate-content-card">
                    <h2>Ganti kata sandi</h2>
                    <form data-submit-once action="{{ route('profile.password') }}" method="POST" class="application-form">
                        @csrf
                        @method('PUT')
                        <label for="current_password">Kata sandi saat ini</label>
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                        @error('current_password', 'password') <span class="field-error">{{ $message }}</span> @enderror

                        <label for="password">Kata sandi baru <span class="label-optional">(min. 8 karakter)</span></label>
                        <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8">
                        @error('password', 'password') <span class="field-error">{{ $message }}</span> @enderror

                        <label for="password_confirmation">Ulangi kata sandi baru</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

                        <button class="button button-primary button-full" type="submit">Ganti kata sandi</button>
                    </form>
                </section>
            </div>
        </div>
    </section>
@endsection
