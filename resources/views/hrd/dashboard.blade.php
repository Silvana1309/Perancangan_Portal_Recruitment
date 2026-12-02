@extends('layouts.hrd')

@section('title', 'Dashboard HRD — Space & Shapes')
@section('page-title', 'Dashboard')

@section('content')
    <div class="hrd-page-title">
        <div><h1>Dashboard rekrutmen</h1><p>Ringkasan proses rekrutmen Space &amp; Shapes.</p></div>
        <a class="button button-primary" href="{{ route('hrd.vacancies.create') }}">＋ Buat lowongan</a>
    </div>

    <section class="stats-grid">
        <article class="stat-card"><span class="stat-icon stat-icon-blue">▤</span><span>Lowongan aktif</span><strong>{{ $stats['active_vacancies'] }}</strong><small>Posisi yang sedang dibuka</small></article>
        <article class="stat-card"><span class="stat-icon stat-icon-cyan">◉</span><span>Total lamaran</span><strong>{{ $stats['applications'] }}</strong><small>Seluruh kandidat masuk</small></article>
        <article class="stat-card"><span class="stat-icon stat-icon-amber">◷</span><span>Perlu ditinjau</span><strong>{{ $stats['new'] }}</strong><small>{{ $oldestNew ? 'Terlama menunggu '.(int) \Illuminate\Support\Carbon::parse($oldestNew)->diffInDays(now()).' hari' : 'Lamaran baru menunggu' }}</small></article>
        <article class="stat-card"><span class="stat-icon stat-icon-green">✓</span><span>Tahap wawancara</span><strong>{{ $stats['interviews'] }}</strong><small>Kandidat dalam proses</small></article>
    </section>

    <section class="panel-card review-queue">
        <div class="panel-heading"><div><h2>Perlu ditinjau</h2><p>Lamaran berstatus Baru atau Ditinjau, skor CV tertinggi lebih dulu</p></div><a href="{{ route('hrd.applications.index', ['status' => 'new', 'sort' => 'skor-tertinggi']) }}">Lihat semua →</a></div>
        @if ($toReview->isEmpty())
            <div class="panel-empty">Tidak ada lamaran yang menunggu keputusan.</div>
        @else
            <ol class="review-queue-list">
                @foreach ($toReview as $application)
                    @php($waiting = (int) $application->dibuat_pada->diffInDays(now()))
                    <li>
                        <a href="{{ route('hrd.applications.show', $application) }}">
                            <span class="queue-score">@if ($application->skor_ai !== null){{ $application->skor_ai }}@else<small>—</small>@endif</span>
                            <span class="queue-who"><strong>{{ $application->nama_lengkap }}</strong><small>{{ $application->vacancy->judul }} · {{ \App\Support\ApplicationStatus::label($application->status) }}</small></span>
                            <span @class(['queue-wait', 'queue-wait-long' => $waiting >= 7])>{{ $waiting === 0 ? 'Masuk hari ini' : 'Menunggu '.$waiting.' hari' }}</span>
                        </a>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    <div class="dashboard-grid">
        <section class="panel-card">
            <div class="panel-heading"><div><h2>Lamaran terbaru</h2><p>Kandidat yang baru bergabung dalam pipeline</p></div><a href="{{ route('hrd.applications.index') }}">Lihat semua →</a></div>
            @if ($recentApplications->isEmpty())
                <div class="panel-empty">Belum ada lamaran kandidat.</div>
            @else
                <div class="table-wrap">
                    <table class="data-table table-stack">
                        <thead><tr><th>KANDIDAT</th><th>POSISI</th><th>STATUS</th><th>MASUK</th></tr></thead>
                        <tbody>
                            @foreach ($recentApplications as $application)
                                <tr>
                                    <td><a class="candidate-cell" href="{{ route('hrd.applications.show', $application) }}"><span class="candidate-avatar">{{ strtoupper(mb_substr($application->nama_lengkap, 0, 1)) }}</span><span><strong>{{ $application->nama_lengkap }}</strong><small>{{ $application->email }}</small></span></a></td>
                                    <td data-label="Posisi">{{ $application->vacancy->judul }}</td>
                                    <td data-label="Status"><span class="status-badge status-{{ $application->status }}">{{ \App\Support\ApplicationStatus::label($application->status) }}</span></td>
                                    <td data-label="Masuk">{{ $application->dibuat_pada->format('d M') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
        <section class="panel-card pipeline-panel">
            <div class="panel-heading"><div><h2>Pipeline kandidat</h2><p>Distribusi status lamaran</p></div></div>
            @php($pipelineLabels = \App\Support\ApplicationStatus::LABELS)
            @foreach ($pipelineLabels as $key => $label)
                @php($count = $pipeline->get($key, 0))
                <div class="pipeline-row"><div><span>{{ $label }}</span><strong>{{ $count }}</strong></div><div class="pipeline-track"><span style="width: {{ $stats['applications'] ? min(100, round($count / $stats['applications'] * 100)) : 0 }}%"></span></div></div>
            @endforeach
            <a class="pipeline-link" href="{{ route('hrd.applications.index') }}">Kelola semua kandidat →</a>
        </section>
    </div>

    <section class="gemini-note"><span class="gemini-icon">✳</span><div><strong>Screening CV berbantuan Gemini</strong><p>Analisis AI memberi skor dan bukti kecocokan sebagai referensi. Semua hasil wajib diverifikasi; keputusan akhir tetap di tangan HRD.</p></div><a href="{{ route('hrd.applications.index', ['screened' => 'no']) }}">Lihat kandidat →</a></section>
@endsection
