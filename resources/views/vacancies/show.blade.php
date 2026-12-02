@extends('layouts.app')

@section('title', $vacancy->judul . ' — Space & Shapes')

@section('content')
    <section class="detail-hero">
        <div class="container">
            <a class="back-link" href="{{ route('vacancies.index') }}">← Kembali ke lowongan</a>
            <div class="detail-heading">
                <div class="company-mark company-mark-large">{{ strtoupper(mb_substr($vacancy->departemen, 0, 1)) }}</div>
                <div>
                    <span class="eyebrow eyebrow-dark">{{ $vacancy->departemen }}</span>
                    <h1>{{ $vacancy->judul }}</h1>
                    <div class="job-meta detail-meta">
                        <span>⌖ {{ $vacancy->lokasi }}</span>
                        <span>{{ $vacancy->sistem_kerja }}</span>
                        <span>{{ $vacancy->jenis_pekerjaan }}</span>
                    </div>
                </div>
            </div>
            <div class="detail-summary">
                <div><span>Lokasi</span><strong>{{ $vacancy->lokasi }}</strong></div>
                <div><span>Tipe pekerjaan</span><strong>{{ $vacancy->jenis_pekerjaan }}</strong></div>
                <div><span>Sistem kerja</span><strong>{{ $vacancy->sistem_kerja }}</strong></div>
                <div><span>Kisaran gaji</span><strong>{{ $vacancy->rentang_gaji ?: 'Dirahasiakan' }}</strong></div>
                @if ($vacancy->tanggal_tutup)
                    <div><span>Batas lamaran</span><strong @class(['closing-soon' => $vacancy->isOpen() && $vacancy->tanggal_tutup->diffInDays(today(), true) <= 3])>{{ $vacancy->tanggal_tutup->translatedFormat('j F Y') }}</strong></div>
                @endif
            </div>
        </div>
    </section>

    <section class="container detail-layout">
        <article class="detail-content">
            <h2>Tentang posisi ini</h2>
            <p class="vacancy-description">{{ $vacancy->deskripsi }}</p>
            <h2>Apa yang kami cari</h2>
            <ul class="requirements-list">
                @foreach ($vacancy->kriteriaSeleksi as $criterion)
                    <li>{{ $criterion->nama_kriteria }}</li>
                @endforeach
            </ul>
        </article>

        <aside class="application-card" id="lamar">
            <span class="eyebrow eyebrow-dark">{{ $vacancy->isOpen() ? 'TERTARIK BERGABUNG?' : 'LOWONGAN DITUTUP' }}</span>
            <h2>{{ $vacancy->isOpen() ? 'Kirim lamaranmu' : 'Lowongan sudah ditutup' }}</h2>
            @if (session('success'))
                <div class="alert-success" role="status">{{ session('success') }}</div>
            @elseif (! $vacancy->isOpen())
                <p>Lowongan ini tidak lagi menerima lamaran{{ $vacancy->tanggal_tutup?->isPast() ? ' sejak '.$vacancy->tanggal_tutup->translatedFormat('j F Y') : '' }}. Lihat posisi lain yang masih dibuka.</p>
                <a class="button button-primary button-full" href="{{ route('vacancies.index') }}#lowongan">Lihat lowongan lain <span aria-hidden="true">→</span></a>
            @elseif (! auth()->check())
                <p>Masuk atau buat akun pelamar untuk mengirim lamaran dan memantau proses seleksi.</p>
                <a class="button button-primary button-full" href="{{ route('login', ['redirect' => route('vacancies.show', $vacancy)]) }}">Masuk untuk melamar <span aria-hidden="true">→</span></a>
                <a class="register-inline" href="{{ route('register', ['redirect' => route('vacancies.show', $vacancy)]) }}">Belum punya akun? Daftar di sini</a>
            @elseif (auth()->user()->peran !== 'applicant')
                <p>Masuk sebagai pelamar untuk mengirim lamaran pekerjaan.</p>
            @elseif ($vacancy->applications()->where('id_pengguna', auth()->id())->exists())
                <div class="alert-success" role="status">Kamu sudah melamar posisi ini. <a href="{{ route('applications.index') }}">Lihat status lamaranmu →</a></div>
            @else
                <p>Lengkapi data di bawah ini. Tim kami akan menghubungimu jika profilmu sesuai.</p>
                <form data-submit-once action="{{ route('applications.store', $vacancy) }}" method="POST" enctype="multipart/form-data" class="application-form">
                    @csrf
                    <div class="candidate-identity"><strong>{{ auth()->user()->nama }}</strong><span>{{ auth()->user()->email }}</span></div>

                    <label for="phone">Nomor telepon</label>
                    <input id="phone" name="phone" type="tel" inputmode="tel" value="{{ old('phone', auth()->user()->no_telepon) }}" autocomplete="tel" placeholder="0812xxxxxxxx" pattern="\+?[0-9][0-9 \-]{7,19}" title="Hanya angka, boleh diawali +62, contoh 081234567890" maxlength="20" aria-describedby="phone-hint" required>
                    <small id="phone-hint" class="field-hint">Nomor aktif WhatsApp, contoh 081234567890 atau +6281234567890.</small>
                    @error('phone') <span class="field-error">{{ $message }}</span> @enderror

                    <span class="field-label" id="resume-label">CV <span class="label-optional">(PDF atau DOCX, maks. 5 MB)</span></span>
                    <label class="upload-zone" for="resume" data-upload data-max-bytes="{{ 5 * 1024 * 1024 }}">
                        <input id="resume" name="resume" type="file" accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" aria-labelledby="resume-label" aria-describedby="resume-hint resume-chosen" required>
                        <span class="upload-icon" aria-hidden="true">⇪</span>
                        <span class="upload-text"><strong>Pilih file CV</strong> <span class="upload-drag">atau seret ke sini</span></span>
                        <span class="upload-chosen" id="resume-chosen" data-upload-name aria-live="polite"></span>
                        <button type="button" class="upload-clear" data-upload-clear hidden>Ganti / hapus</button>
                    </label>
                    <span class="field-error" data-upload-error role="alert" hidden></span>
                    <small id="resume-hint" class="field-hint">Disarankan PDF yang dibuat dari Word/Canva (bukan hasil foto atau scan), tanpa password. Tulis bulan dan tahun mulai–selesai setiap pengalaman kerja agar mudah dibaca.</small>
                    @error('resume') <span class="field-error">{{ $message }}</span> @enderror

                    <label for="cover_letter">Pesan untuk tim <span class="label-optional">(opsional)</span></label>
                    <textarea id="cover_letter" name="cover_letter" rows="4" maxlength="3000">{{ old('cover_letter') }}</textarea>
                    @error('cover_letter') <span class="field-error">{{ $message }}</span> @enderror

                    <label class="consent-check">
                        <input type="checkbox" name="ai_consent" value="1" @checked(old('ai_consent')) required>
                        <span>Saya setuju CV saya dianalisis otomatis oleh AI (Google Gemini) untuk membantu tim HRD. Keputusan seleksi tetap dibuat oleh HRD. <a href="{{ route('privacy') }}" target="_blank" rel="noopener">Kebijakan privasi</a></span>
                    </label>
                    @error('ai_consent') <span class="field-error">{{ $message }}</span> @enderror

                    <button class="button button-primary button-full" type="submit" data-loading-text="Mengirim lamaran…">Kirim lamaran <span aria-hidden="true">→</span></button>
                </form>
            @endif
        </aside>
    </section>

    @if ($vacancy->isOpen() && ! session('success'))
        <div class="sticky-apply" data-sticky-apply data-target="lamar">
            <div><strong>{{ $vacancy->judul }}</strong><small>{{ $vacancy->lokasi }} · {{ $vacancy->sistem_kerja }}</small></div>
            <a class="button button-primary" href="#lamar">Lamar sekarang <span aria-hidden="true">↓</span></a>
        </div>
    @endif
@endsection
