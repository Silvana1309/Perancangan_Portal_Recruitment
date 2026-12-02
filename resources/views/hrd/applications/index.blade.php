@extends('layouts.hrd')

@section('title', 'Kandidat & CV — Dashboard HRD')
@section('page-title', 'Kandidat & CV')

@section('content')
    <div class="hrd-page-title">
        <div><h1>Kandidat &amp; lamaran</h1><p>Tinjau CV, analisis kecocokan, dan kelola tahap seleksi.</p></div>
    </div>
    <section class="panel-card candidate-list-card">
        <form class="hrd-filter" method="GET" action="{{ route('hrd.applications.index') }}" data-ajax-filter>
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama atau email">
            <select name="vacancy_id"><option value="">Semua posisi</option>@foreach ($vacancies as $vacancy)<option value="{{ $vacancy->id }}" @selected(($filters['vacancy_id'] ?? '') == $vacancy->id)>{{ $vacancy->judul }}</option>@endforeach</select>
            <select name="status"><option value="">Semua status</option>@foreach ($statuses as $key => $label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach</select>
            <select name="screened"><option value="">Semua CV</option><option value="yes" @selected(($filters['screened'] ?? '') === 'yes')>Sudah dianalisis</option><option value="no" @selected(($filters['screened'] ?? '') === 'no')>Belum dianalisis</option></select>
            <select name="sort" aria-label="Urutkan">@foreach ($sorts as $key => $label)<option value="{{ $key }}" @selected(($filters['sort'] ?? 'terbaru') === $key)>Urutkan: {{ $label }}</option>@endforeach</select>
            <noscript><button type="submit" class="button button-outline">Terapkan</button></noscript>
        </form>
        <div class="batch-toolbar">@fragment('application-count')<p data-ajax-region="application-count"><strong>{{ $applications->total() }} lamaran</strong> ditemukan · CV baru dianalisis otomatis</p>@endfragment<div class="batch-actions"><button class="button button-primary" type="submit" form="pending-analysis-form">✳ Analisis semua yang belum</button></div></div>
        <div class="bulk-status-bar" data-selection-only>
            <label for="bulk_status" data-selection-count>Kandidat yang dicentang:</label>
            <select id="bulk_status" name="bulk_status" form="batch-analysis-form"><option value="">Pilih status…</option>@foreach ($bulkStatuses as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
            <input type="text" name="bulk_note" form="batch-analysis-form" maxlength="1000" placeholder="Pesan untuk kandidat (opsional)" aria-label="Pesan untuk kandidat (opsional)">
            <button class="button button-outline" type="submit" form="batch-analysis-form">✳ Analisis CV terpilih</button>
            <button class="button button-outline" type="submit" form="batch-analysis-form" formaction="{{ route('hrd.applications.bulk-status') }}" data-bulk-status data-send-email="{{ $emailEnabled ? 'true' : 'false' }}" data-limit="{{ $bulkLimit }}">Ubah status terpilih</button>
            <small class="field-hint">Centang kandidat di tabel, lalu analisis ulang (maks. 5) atau ubah statusnya sekaligus (maks. {{ $bulkLimit }}). Wawancara dan Diterima diubah satu per satu dari halaman kandidat.</small>
        </div>
        <form id="batch-analysis-form" action="{{ route('hrd.applications.analyze-batch') }}" method="POST">@csrf</form>
        <form id="pending-analysis-form" action="{{ route('hrd.applications.analyze-pending') }}" method="POST">@csrf</form>
        @fragment('application-results')
        <div data-ajax-region="application-results" aria-live="polite">
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th><span class="visually-hidden">Pilih</span></th><th>KANDIDAT</th><th>POSISI</th><th>SKOR CV · PENGALAMAN</th><th>STATUS</th><th>MASUK</th><th></th></tr></thead>
                <tbody>
                    @forelse ($applications as $application)
                        <tr>
                            <td><input form="batch-analysis-form" type="checkbox" name="application_ids[]" value="{{ $application->id }}" aria-label="Pilih {{ $application->nama_lengkap }}"></td>
                            <td><a class="candidate-cell" href="{{ route('hrd.applications.show', $application) }}"><span class="candidate-avatar">{{ strtoupper(mb_substr($application->nama_lengkap, 0, 1)) }}</span><span><strong>{{ $application->nama_lengkap }}</strong><small>{{ $application->email }}</small></span></a></td>
                            <td>{{ $application->vacancy->judul }}</td>
                            <td>@if ($application->skor_ai !== null)@php($band = \App\Support\ScoreBand::for($application->skor_ai))<span class="score-pill">{{ $application->skor_ai }}</span> <span class="score-band score-band-{{ $band['key'] }}">{{ $band['label'] }}</span>@if (! empty($application->hasil_analisis_ai['mandatory_unmet']))<span class="score-band score-band-low mandatory-flag" title="Tidak ada bukti di CV untuk: {{ implode('; ', $application->hasil_analisis_ai['mandatory_unmet']) }}">Tidak memenuhi syarat wajib</span>@endif @if (isset($application->hasil_analisis_ai['experience']['relevant_years']))<small class="table-subtitle">{{ str_replace('.', ',', (string) $application->hasil_analisis_ai['experience']['relevant_years']) }} tahun pengalaman relevan</small>@endif @else<span class="muted-text">Belum dianalisis</span>@endif</td>
                            <td><span class="status-badge status-{{ $application->status }}">{{ $statuses[$application->status] }}</span></td>
                            <td>{{ $application->dibuat_pada->format('d M Y') }}</td>
                            <td><a class="small-action" href="{{ route('hrd.applications.show', $application) }}">Tinjau →</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="panel-empty">Belum ada kandidat yang sesuai dengan filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $applications->links() }}</div>
        </div>
        @endfragment
    </section>
    <p class="privacy-note"><strong>Privasi AI:</strong> Setiap CV yang masuk dikirim otomatis ke Google Gemini untuk dianalisis. Hasilnya merupakan saran, bukan keputusan otomatis. HRD wajib memeriksa bukti dan membuat keputusan sendiri.</p>
@endsection
