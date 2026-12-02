@extends('layouts.app')

@section('title', 'Status Lamaran — Space & Shapes')

@section('content')
    <section class="candidate-page container" @if ($startAnalysis) data-start-analysis="{{ route('applications.analyze', $jobApplication) }}" @endif>
        <a class="back-link" href="{{ route('applications.index') }}">← Kembali ke lamaran saya</a>
        @if (session('success'))
            <div class="alert-success" role="status">{{ session('success') }}</div>
        @endif
        <div class="application-detail-header">
            <div class="company-mark company-mark-large">{{ strtoupper(mb_substr($jobApplication->vacancy->departemen, 0, 1)) }}</div>
            <div>
                <span class="eyebrow eyebrow-dark">{{ $jobApplication->vacancy->departemen }}</span>
                <h1>{{ $jobApplication->vacancy->judul }}</h1>
                <p>{{ $jobApplication->vacancy->lokasi }} · {{ $jobApplication->dibuat_pada->format('d M Y') }}</p>
            </div>
            <span class="status-badge status-{{ $jobApplication->status }}">{{ \App\Support\ApplicationStatus::applicantLabel($jobApplication->status) }}</span>
        </div>
        @if (in_array($jobApplication->status, ['accepted', 'rejected'], true))
            <div class="{{ $jobApplication->status === 'accepted' ? 'alert-success' : 'alert-info' }}">
                {{ $jobApplication->status === 'accepted' ? 'Selamat! Kamu diterima untuk posisi '.$jobApplication->vacancy->judul.'. Tim kami akan menghubungimu melalui email atau telepon untuk langkah selanjutnya.' : 'Terima kasih atas ketertarikanmu. Untuk saat ini, lamaranmu belum dapat kami lanjutkan. Semoga sukses untuk perjalanan karier berikutnya.' }}
            </div>
        @endif
        @if ($jobApplication->status === 'interview' && $jobApplication->jadwal_wawancara)
            <div class="interview-card" role="status">
                <span class="eyebrow eyebrow-dark">JADWAL WAWANCARA</span>
                <strong>{{ $jobApplication->interviewSchedule() }}</strong>
                <p>Tempat/link:
                    @if ($jobApplication->interviewLocationIsLink())
                        <a href="{{ $jobApplication->lokasi_wawancara }}" target="_blank" rel="noopener noreferrer">{{ $jobApplication->lokasi_wawancara }}</a>
                    @else
                        {{ $jobApplication->lokasi_wawancara }}
                    @endif
                </p>
                <small>Tidak bisa hadir? Balas email pemberitahuan dari kami untuk meminta jadwal lain.</small>
            </div>
        @endif
        <div class="application-progress-grid">
            <article class="candidate-content-card">
                <h2>Riwayat seleksi</h2>
                <ol class="timeline">
                    @foreach ($jobApplication->histories as $history)
                        <li class="timeline-item">
                            <span class="timeline-dot {{ $history->jenis === 'screening' ? 'timeline-dot-ai' : '' }}"></span>
                            <div>
                                <strong>{{ $history->judul }}</strong>
                                <p>{{ $history->keterangan }}</p>
                                <small>{{ $history->dibuat_pada->format('d M Y, H:i') }}</small>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </article>
            <aside class="candidate-content-card">
                <h2>Informasi lamaran</h2>
                <div class="candidate-info-row"><span>Nama</span><strong>{{ $jobApplication->nama_lengkap }}</strong></div>
                <div class="candidate-info-row"><span>Email</span><strong>{{ $jobApplication->email }}</strong></div>
                <div class="candidate-info-row"><span>Telepon</span><strong>{{ $jobApplication->no_telepon }}</strong></div>
                <div class="candidate-info-row"><span>Tanggal melamar</span><strong>{{ $jobApplication->dibuat_pada->format('d M Y') }}</strong></div>
                @if (str_ends_with(strtolower($jobApplication->file_cv), '.pdf'))
                    <a class="button button-outline button-full" href="{{ route('applications.resume', $jobApplication) }}" target="_blank" rel="noopener">Lihat CV saya <span aria-hidden="true">↗</span></a>
                @endif
                <a class="button button-outline button-full" href="{{ route('applications.resume', [$jobApplication, 'unduh' => 1]) }}">Unduh CV saya <span aria-hidden="true">↓</span></a>
            </aside>
        </div>
    </section>
@endsection
