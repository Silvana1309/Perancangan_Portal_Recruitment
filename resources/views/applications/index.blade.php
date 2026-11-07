@extends('layouts.app')

@section('title', 'Lamaran Saya — Space & Shapes')

@section('content')
    <section class="candidate-page container">
        <span class="eyebrow eyebrow-dark">RUANG KARIERMU</span>
        <div class="candidate-heading">
            <div>
                <h1>Halo, {{ auth()->user()->name }}</h1>
                <p>Berikut perkembangan proses rekrutmenmu.</p>
            </div>
            <a class="button button-primary" href="{{ route('vacancies.index') }}">Cari lowongan <span aria-hidden="true">→</span></a>
        </div>
        @if (session('success'))
            <div class="alert-success" role="status">{{ session('success') }}</div>
        @endif
        <div class="candidate-applications">
            @php($statusLabels = ['new' => 'Terkirim', 'reviewing' => 'Sedang ditinjau', 'interview' => 'Wawancara', 'accepted' => 'Lolos', 'rejected' => 'Belum lolos'])
            @forelse ($applications as $application)
                <a class="candidate-application" href="{{ route('applications.show', $application) }}">
                    <div class="company-mark">{{ strtoupper(mb_substr($application->vacancy->department, 0, 1)) }}</div>
                    <div class="candidate-application-info">
                        <h2>{{ $application->vacancy->title }}</h2>
                        <p>{{ $application->vacancy->department }} <span>·</span> {{ $application->vacancy->location }}</p>
                        <small>Dikirim {{ $application->created_at->format('d M Y') }}</small>
                    </div>
                    <span class="status-badge status-{{ $application->status }}">{{ $statusLabels[$application->status] ?? $application->status }}</span>
                    <span class="job-arrow" aria-hidden="true">→</span>
                </a>
            @empty
                <div class="empty-state">
                    <span aria-hidden="true">⌕</span>
                    <h3>Belum ada lamaran</h3>
                    <p>Lowongan yang kamu lamar akan muncul di sini.</p>
                    <a class="button button-primary" href="{{ route('vacancies.index') }}">Jelajahi lowongan</a>
                </div>
            @endforelse
        </div>
        <div class="pagination-wrap">{{ $applications->links() }}</div>
    </section>
@endsection
