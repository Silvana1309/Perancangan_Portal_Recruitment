@extends('layouts.app')

@section('title', 'Status Lamaran — Space & Shapes')

@section('content')
    <section class="candidate-page container">
        <a class="back-link" href="{{ route('applications.index') }}">← Kembali ke lamaran saya</a>
        @if (session('success'))
            <div class="alert-success" role="status">{{ session('success') }}</div>
        @endif
        <div class="application-detail-header">
            <div class="company-mark company-mark-large">{{ strtoupper(mb_substr($jobApplication->vacancy->department, 0, 1)) }}</div>
            <div>
                <span class="eyebrow eyebrow-dark">{{ $jobApplication->vacancy->department }}</span>
                <h1>{{ $jobApplication->vacancy->title }}</h1>
                <p>{{ $jobApplication->vacancy->location }} · {{ $jobApplication->created_at->format('d M Y') }}</p>
            </div>
            <span class="status-badge status-{{ $jobApplication->status }}">{{ match($jobApplication->status) { 'new' => 'Terkirim', 'reviewing' => 'Sedang ditinjau', 'interview' => 'Wawancara', 'accepted' => 'Lolos', 'rejected' => 'Belum lolos', default => $jobApplication->status } }}</span>
        </div>
        @if (in_array($jobApplication->status, ['accepted', 'rejected'], true))
            <div class="{{ $jobApplication->status === 'accepted' ? 'alert-success' : 'alert-info' }}">
                {{ $jobApplication->status === 'accepted' ? 'Selamat! Kamu lolos ke tahap berikutnya. Tim kami akan menghubungimu melalui email.' : 'Terima kasih atas ketertarikanmu. Untuk saat ini, lamaranmu belum dapat kami lanjutkan. Semoga sukses untuk perjalanan karier berikutnya.' }}
            </div>
        @endif
        <div class="application-progress-grid">
            <article class="candidate-content-card">
                <h2>Riwayat seleksi</h2>
                <ol class="timeline">
                    @foreach ($jobApplication->histories as $history)
                        <li class="timeline-item">
                            <span class="timeline-dot {{ $history->type === 'screening' ? 'timeline-dot-ai' : '' }}"></span>
                            <div>
                                <strong>{{ $history->title }}</strong>
                                <p>{{ $history->description }}</p>
                                <small>{{ $history->created_at->format('d M Y, H:i') }}</small>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </article>
            <aside class="candidate-content-card">
                <h2>Informasi lamaran</h2>
                <div class="candidate-info-row"><span>Nama</span><strong>{{ $jobApplication->full_name }}</strong></div>
                <div class="candidate-info-row"><span>Email</span><strong>{{ $jobApplication->email }}</strong></div>
                <div class="candidate-info-row"><span>Telepon</span><strong>{{ $jobApplication->phone }}</strong></div>
                <div class="candidate-info-row"><span>Tanggal melamar</span><strong>{{ $jobApplication->created_at->format('d M Y') }}</strong></div>
                @if (str_ends_with(strtolower($jobApplication->resume_path), '.pdf'))
                    <a class="button button-outline button-full" href="{{ route('applications.resume', $jobApplication) }}" target="_blank" rel="noopener">Lihat CV saya <span aria-hidden="true">↗</span></a>
                @endif
                <a class="button button-outline button-full" href="{{ route('applications.resume', [$jobApplication, 'unduh' => 1]) }}">Unduh CV saya <span aria-hidden="true">↓</span></a>
            </aside>
        </div>
    </section>
@endsection
