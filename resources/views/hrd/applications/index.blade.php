@extends('layouts.hrd')

@section('title', 'Kandidat & CV — Dashboard HRD')
@section('page-title', 'Kandidat & CV')

@section('content')
    <div class="hrd-page-title">
        <div><h1>Kandidat &amp; lamaran</h1><p>Tinjau CV, analisis kecocokan, dan kelola tahap seleksi.</p></div>
    </div>
    <section class="panel-card candidate-list-card">
        <form class="hrd-filter" method="GET" action="{{ route('hrd.applications.index') }}">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama atau email">
            <select name="vacancy_id"><option value="">Semua posisi</option>@foreach ($vacancies as $vacancy)<option value="{{ $vacancy->id }}" @selected(($filters['vacancy_id'] ?? '') == $vacancy->id)>{{ $vacancy->title }}</option>@endforeach</select>
            <select name="status"><option value="">Semua status</option>@foreach ($statuses as $key => $label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach</select>
            <select name="screened"><option value="">Semua CV</option><option value="yes" @selected(($filters['screened'] ?? '') === 'yes')>Sudah dianalisis</option><option value="no" @selected(($filters['screened'] ?? '') === 'no')>Belum dianalisis</option></select>
            <button type="submit" class="button button-outline">Terapkan</button>
        </form>
        <div class="batch-toolbar"><p>{{ $applications->total() }} lamaran ditemukan · CV baru dianalisis otomatis. Pilih hingga 5 kandidat untuk analisis ulang.</p><div class="batch-actions"><button class="button button-outline" type="submit" form="batch-analysis-form">✳ Analisis CV terpilih</button><button class="button button-primary" type="submit" form="pending-analysis-form">✳ Analisis semua yang belum</button></div></div>
        <form id="batch-analysis-form" action="{{ route('hrd.applications.analyze-batch') }}" method="POST">@csrf</form>
        <form id="pending-analysis-form" action="{{ route('hrd.applications.analyze-pending') }}" method="POST">@csrf</form>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th><span class="visually-hidden">Pilih</span></th><th>KANDIDAT</th><th>POSISI</th><th>SKOR CV · PENGALAMAN</th><th>STATUS</th><th>MASUK</th><th></th></tr></thead>
                <tbody>
                    @forelse ($applications as $application)
                        <tr>
                            <td><input form="batch-analysis-form" type="checkbox" name="application_ids[]" value="{{ $application->id }}" aria-label="Pilih {{ $application->full_name }}"></td>
                            <td><a class="candidate-cell" href="{{ route('hrd.applications.show', $application) }}"><span class="candidate-avatar">{{ strtoupper(mb_substr($application->full_name, 0, 1)) }}</span><span><strong>{{ $application->full_name }}</strong><small>{{ $application->email }}</small></span></a></td>
                            <td>{{ $application->vacancy->title }}</td>
                            <td>@if ($application->ai_score !== null)<span class="score-pill">{{ $application->ai_score }}%</span>@if (isset($application->ai_analysis['experience']['relevant_years']))<small class="table-subtitle">{{ str_replace('.', ',', (string) $application->ai_analysis['experience']['relevant_years']) }} th pengalaman relevan</small>@endif @else<span class="muted-text">Belum dianalisis</span>@endif</td>
                            <td><span class="status-badge status-{{ $application->status }}">{{ $statuses[$application->status] }}</span></td>
                            <td>{{ $application->created_at->format('d M Y') }}</td>
                            <td><a class="small-action" href="{{ route('hrd.applications.show', $application) }}">Tinjau →</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="panel-empty">Belum ada kandidat yang sesuai dengan filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $applications->links() }}</div>
    </section>
    <p class="privacy-note"><strong>Privasi AI:</strong> Setiap CV yang masuk dikirim otomatis ke Google Gemini untuk dianalisis. Hasilnya merupakan saran, bukan keputusan otomatis. HRD wajib memeriksa bukti dan membuat keputusan sendiri.</p>
@endsection
