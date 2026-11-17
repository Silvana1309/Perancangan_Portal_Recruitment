@extends('layouts.hrd')

@section('title', $application->full_name.' — Tinjau Kandidat')
@section('page-title', 'Tinjau kandidat')

@section('content')
    <div class="hrd-page-title">
        <div><a class="back-link" href="{{ route('hrd.applications.index') }}">← Kembali ke daftar kandidat</a><h1>{{ $application->full_name }}</h1><p>{{ $application->vacancy->title }} · Lamaran {{ $application->created_at->format('d M Y') }}</p></div>
        <div class="candidate-actions">
            @if ($cvViewable)
                <a class="button button-outline" href="{{ route('hrd.applications.resume', $application) }}" target="_blank" rel="noopener">Lihat CV <span aria-hidden="true">↗</span></a>
            @endif
            <a class="button button-outline" href="{{ route('hrd.applications.resume', [$application, 'unduh' => 1]) }}">Unduh CV <span aria-hidden="true">↓</span></a>
            <form action="{{ route('hrd.applications.analyze', $application) }}" method="POST">@csrf<button class="button button-ai" type="submit">✳ {{ $application->ai_score !== null ? 'Analisis ulang' : 'Analisis dengan Gemini' }}</button></form>
        </div>
    </div>
    <div class="review-grid">
        <div class="review-main">
            <section class="panel-card candidate-profile">
                <h2>Profil kandidat</h2>
                <div class="profile-fields"><div><span>Email</span><strong><a href="mailto:{{ $application->email }}">{{ $application->email }}</a></strong></div><div><span>Telepon</span><strong><a href="tel:{{ $application->phone }}">{{ $application->phone }}</a></strong></div><div><span>Posisi</span><strong>{{ $application->vacancy->title }}</strong></div><div><span>Departemen</span><strong>{{ $application->vacancy->department }}</strong></div>@if ($application->applicant?->city)<div><span>Domisili</span><strong>{{ $application->applicant->city }}</strong></div>@endif @if ($application->applicant?->portfolio_url)<div><span>Portofolio</span><strong><a href="{{ $application->applicant->portfolio_url }}" target="_blank" rel="noopener noreferrer">Buka tautan</a></strong></div>@endif</div>
                @if ($application->cover_letter)<h3>Pesan kandidat</h3><p class="candidate-letter">{{ $application->cover_letter }}</p>@endif
            </section>
            <section class="panel-card cv-preview-card">
                <div class="panel-heading"><div><h2>CV kandidat</h2><p>{{ $cvViewable ? 'Dibaca langsung di halaman ini.' : 'File DOCX tidak dapat ditampilkan di browser. Silakan unduh untuk membacanya.' }}</p></div>
                    @if ($cvViewable)<a class="small-action" href="{{ route('hrd.applications.resume', $application) }}" target="_blank" rel="noopener">Buka layar penuh ↗</a>@endif
                </div>
                @if ($cvViewable)
                    <iframe class="cv-preview" src="{{ route('hrd.applications.resume', $application) }}#view=FitH" title="CV {{ $application->full_name }}"></iframe>
                    <p class="cv-preview-fallback">CV tidak tampil (misalnya di HP)? <a href="{{ route('hrd.applications.resume', $application) }}" target="_blank" rel="noopener">Buka CV di tab baru</a>.</p>
                @else
                    <a class="button button-outline" href="{{ route('hrd.applications.resume', [$application, 'unduh' => 1]) }}">Unduh CV <span aria-hidden="true">↓</span></a>
                @endif
            </section>
            <section class="panel-card ai-analysis-card">
                <div class="panel-heading"><div><h2>Analisis kecocokan CV</h2><p>Evaluasi Gemini terhadap kriteria posisi</p></div>@if ($application->ai_score !== null)<span class="score-large">{{ $application->ai_score }}<small>/100</small></span>@endif</div>
                @if ($application->ai_analysis)
                    <div class="ai-summary"><strong>{{ $application->ai_analysis['recommendation'] ?? 'Rekomendasi' }}</strong><p>{{ $application->ai_analysis['summary'] ?? '' }}</p></div>
                    @if ($experience = $application->ai_analysis['experience'] ?? null)
                        @php($years = fn (float $value): string => str_replace('.', ',', (string) round($value, 1)))
                        <div class="experience-card">
                            <h3>Pengalaman kerja</h3>
                            <div class="experience-stats">
                                <div><span>Total pengalaman</span><strong>{{ $years($experience['total_years']) }} tahun</strong></div>
                                <div><span>Relevan dengan job desk</span><strong>{{ $years($experience['relevant_years']) }} tahun</strong></div>
                                <div><span>Diminta lowongan</span><strong>{{ $experience['required_years'] === null ? 'Tidak disebutkan' : 'Min. '.$years($experience['required_years']).' tahun' }}</strong></div>
                            </div>
                            @if ($experience['meets_requirement'] !== null)
                                <p class="{{ $experience['meets_requirement'] ? 'evidence-found' : 'evidence-missing' }}">{{ $experience['meets_requirement'] ? '✓ Pengalaman relevan memenuhi syarat minimal' : '• Pengalaman relevan kurang dari syarat minimal' }}</p>
                            @endif
                            @if ($experience['explanation'])<p>{{ $experience['explanation'] }}</p>@endif
                            @if ($experience['roles'])
                                <ul class="experience-roles">
                                    @foreach ($experience['roles'] as $role)
                                        <li><strong>{{ $role['title'] }}</strong> <span>{{ $role['period'] }}{{ $role['years'] !== null ? ' · '.$years($role['years']).' th' : '' }}</span> <small class="{{ $role['relevant'] ? 'evidence-found' : 'muted-text' }}">{{ $role['relevant'] ? 'Relevan' : 'Kurang relevan' }}</small></li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif
                    <h3>Skor per kriteria dan bukti</h3>
                    <div class="criteria-list">
                        @foreach ($application->ai_analysis['criteria'] ?? [] as $criterion)
                            <article class="criterion-card">
                                <div><strong>{{ $criterion['requirement'] }}</strong><span class="score-mini">{{ $criterion['score'] }}%</span></div>
                                <p>{{ $criterion['evidence'] }}</p>
                                <small class="{{ $criterion['matched'] ? 'evidence-found' : 'evidence-missing' }}">{{ $criterion['matched'] ? '✓ Bukti kecocokan ditemukan' : '• Bukti belum ditemukan' }}</small>
                            </article>
                        @endforeach
                    </div>
                    <div class="ai-strengths">
                        <div><h3>Kekuatan</h3><ul>@forelse ($application->ai_analysis['strengths'] ?? [] as $point)<li>{{ $point }}</li>@empty<li>Tidak ada kekuatan yang dirangkum.</li>@endforelse</ul></div>
                        <div><h3>Perlu diverifikasi</h3><ul>@forelse ($application->ai_analysis['gaps'] ?? [] as $point)<li>{{ $point }}</li>@empty<li>Tidak ada gap yang dirangkum.</li>@endforelse</ul></div>
                    </div>
                    <p class="ai-disclaimer">Analisis AI dapat keliru dan hanya merupakan rekomendasi. Verifikasi setiap bukti di CV; jangan gunakan skor sebagai keputusan otomatis.</p>
                @else
                    <div class="ai-empty"><span>✳</span><h3>Belum ada analisis CV</h3><p>CV baru dianalisis otomatis beberapa saat setelah lamaran masuk. Jika belum muncul atau analisis gagal, klik “Analisis dengan Gemini”.</p><small>Lihat riwayat proses di bawah untuk pesan kegagalan analisis otomatis.</small></div>
                @endif
            </section>
        </div>
        <aside class="review-aside">
            <section class="panel-card decision-card">
                <span class="eyebrow eyebrow-dark">KEPUTUSAN HRD</span><h2>Perbarui tahap seleksi</h2>
                <form action="{{ route('hrd.applications.status', $application) }}" method="POST" class="decision-form">@csrf @method('PUT')
                    <label for="status">Status kandidat</label>
                    <select id="status" name="status" required>@foreach ($statuses as $key => $label)<option value="{{ $key }}" @selected($application->status === $key)>{{ $label }}</option>@endforeach</select>
                    <label for="note">Catatan untuk email (opsional)</label>
                    <textarea id="note" name="note" rows="4" maxlength="1000" placeholder="Pesan singkat kepada kandidat..."></textarea>
                    <button class="button button-primary button-full" type="submit">Simpan &amp; kirim email <span aria-hidden="true">→</span></button>
                </form>
                <p class="email-notice">Pastikan SMTP sudah dikonfigurasi. MAIL_MAILER=log tidak mengirim email kepada kandidat.</p>
            </section>
            <section class="panel-card history-card">
                <h2>Riwayat rekrutmen</h2>
                <ol class="timeline">
                    @foreach ($application->histories as $history)
                        <li class="timeline-item">
                            <span class="timeline-dot {{ $history->type === 'screening' ? 'timeline-dot-ai' : '' }}"></span>
                            <div><strong>{{ $history->title }}</strong><p>{{ $history->description }}</p><small>{{ $history->created_at->format('d M Y, H:i') }}@if ($history->actor) · {{ $history->actor->name }}@endif</small></div>
                        </li>
                    @endforeach
                </ol>
            </section>
        </aside>
    </div>
@endsection
