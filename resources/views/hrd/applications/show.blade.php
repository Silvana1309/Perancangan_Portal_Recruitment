@extends('layouts.hrd')

@section('title', $application->nama_lengkap.' — Tinjau Kandidat')
@section('page-title', 'Tinjau kandidat')

@section('content')
    <div class="hrd-page-title">
        <div><a class="back-link" href="{{ route('hrd.applications.index') }}">← Kembali ke daftar kandidat</a><h1>{{ $application->nama_lengkap }}</h1><p>{{ $application->vacancy->judul }} · Lamaran {{ $application->dibuat_pada->format('d M Y') }}</p></div>
        <div class="candidate-actions">
            @if ($cvViewable)
                <a class="button button-outline" href="{{ route('hrd.applications.resume', $application) }}" target="_blank" rel="noopener">Lihat CV <span aria-hidden="true">↗</span></a>
            @endif
            <a class="button button-outline" href="{{ route('hrd.applications.resume', [$application, 'unduh' => 1]) }}">Unduh CV <span aria-hidden="true">↓</span></a>
            <form action="{{ route('hrd.applications.analyze', $application) }}" method="POST">@csrf<button class="button button-ai" type="submit">✳ {{ $application->skor_ai !== null ? 'Analisis ulang' : 'Analisis dengan Gemini' }}</button></form>
        </div>
    </div>
    <div class="review-grid">
        <div class="review-main">
            <section class="panel-card candidate-profile">
                <h2>Profil kandidat</h2>
                <div class="profile-fields"><div><span>Email</span><strong><a href="mailto:{{ $application->email }}">{{ $application->email }}</a></strong></div><div><span>Telepon</span><strong><a href="tel:{{ $application->no_telepon }}">{{ $application->no_telepon }}</a></strong></div><div><span>Posisi</span><strong>{{ $application->vacancy->judul }}</strong></div><div><span>Departemen</span><strong>{{ $application->vacancy->departemen }}</strong></div>@if ($application->applicant?->domisili)<div><span>Domisili</span><strong>{{ $application->applicant->domisili }}</strong></div>@endif @if ($application->applicant?->url_portofolio)<div><span>Portofolio</span><strong><a href="{{ $application->applicant->url_portofolio }}" target="_blank" rel="noopener noreferrer">Buka tautan</a></strong></div>@endif</div>
                @if ($application->surat_lamaran)<h3>Pesan kandidat</h3><p class="candidate-letter">{{ $application->surat_lamaran }}</p>@endif
            </section>
            <section class="panel-card ai-analysis-card">
                <div class="panel-heading"><div><h2>Analisis kecocokan CV</h2><p>Gemini menilai tiap kriteria seleksi; skor total dihitung sistem</p></div>@if ($application->skor_ai !== null)<span class="score-large">{{ $application->skor_ai }}<small>/100</small></span>@endif</div>
                @if ($application->hasil_analisis_ai)
                    @php($band = \App\Support\ScoreBand::for($application->skor_ai ?? 0))
                    <div class="ai-verdict ai-verdict-{{ $band['key'] }}">
                        <span class="score-band score-band-{{ $band['key'] }}">{{ $band['label'] }}</span>
                        <strong>{{ $band['advice'] }}</strong>
                    </div>
                    @if (! empty($application->hasil_analisis_ai['mandatory_unmet']))
                        <div class="mandatory-warning" role="note"><strong>Tidak memenuhi syarat wajib.</strong> Tidak ada bukti yang cukup di CV untuk: {{ implode('; ', $application->hasil_analisis_ai['mandatory_unmet']) }}. Cek CV untuk memastikan sebelum memutuskan.</div>
                    @endif
                    @if ($interviewCriteria->isNotEmpty())
                        <div class="interview-criteria"><strong>Dinilai saat wawancara</strong> <span class="muted-text">(tidak masuk skor CV)</span><ul>@foreach ($interviewCriteria as $criterion)<li>{{ $criterion->nama_kriteria }}@if ($criterion->bobot >= 4) <small class="muted-text">· bobot {{ $criterion->bobot }}</small>@endif</li>@endforeach</ul></div>
                    @endif
                    <div class="ai-summary">
                        @if (! empty($application->hasil_analisis_ai['recommendation']))<strong>Saran AI: {{ $application->hasil_analisis_ai['recommendation'] }}</strong>@endif
                        <p>{{ $application->hasil_analisis_ai['summary'] ?? '' }}</p>
                    </div>
                    <details class="score-legend">
                        <summary>Cara membaca skor</summary>
                        <p>Skor 0–100 menunjukkan seberapa kuat bukti di CV untuk kriteria seleksi lowongan. Ini bukan nilai kandidat. Batas kategori diatur HRD di menu <a href="{{ route('hrd.selection.index') }}">Kriteria seleksi</a>.</p>
                        <ul>
                            @foreach (\App\Support\ScoreBand::all() as $item)
                                <li><span class="score-band score-band-{{ $item['key'] }}">{{ $item['range'] }} · {{ $item['label'] }}</span> {{ $item['advice'] }}</li>
                            @endforeach
                        </ul>
                    </details>
                    @if ($experience = $application->hasil_analisis_ai['experience'] ?? null)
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
                            <p class="muted-text experience-source">{{ ! empty($experience['computed']) ? 'Lama pengalaman dihitung otomatis oleh sistem dari tanggal mulai dan selesai di CV; masa kerja yang tumpang tindih dihitung sekali.' : 'Lama pengalaman adalah perkiraan AI karena sebagian tanggal di CV tidak jelas. Cek kembali di CV.' }}</p>
                            @if ($experience['roles'])
                                <ul class="experience-roles">
                                    @foreach ($experience['roles'] as $role)
                                        <li><strong>{{ $role['title'] }}</strong> <span>{{ $role['period'] }}{{ $role['years'] !== null ? ' · '.$years($role['years']).' tahun' : '' }}</span> <small class="{{ $role['relevant'] ? 'evidence-found' : 'muted-text' }}">{{ $role['relevant'] ? 'Relevan' : 'Kurang relevan' }}</small></li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif
                    @php($criteriaScores = $application->hasil_analisis_ai['criteria'] ?? [])
                    @if (($application->hasil_analisis_ai['score_method'] ?? null) === 'weighted_average')
                        @php($totalWeight = array_sum(array_column($criteriaScores, 'weight')))
                        @php($totalWeighted = array_sum(array_map(fn ($criterion) => $criterion['score'] * $criterion['weight'], $criteriaScores)))
                        <div class="score-formula">
                            <h3>Cara skor {{ $application->skor_ai }} dihitung</h3>
                            <p>Gemini menilai setiap kriteria dengan skala 0 / 25 / 50 / 75 / 100 berdasarkan bukti di CV. Sistem lalu menghitung rata-rata berbobot sesuai bobot yang ditetapkan HRD:</p>
                            <p class="formula-line">Skor CV = Σ (skor kriteria × bobot) ÷ Σ bobot</p>
                            <div class="table-wrap">
                                <table class="data-table formula-table">
                                    <thead><tr><th>KRITERIA</th><th>SKOR</th><th>BOBOT</th><th>SKOR × BOBOT</th></tr></thead>
                                    <tbody>
                                        @foreach ($criteriaScores as $criterion)
                                            <tr><td>{{ $criterion['requirement'] }}</td><td>{{ $criterion['score'] }}</td><td>{{ $criterion['weight'] }} <small class="muted-text">{{ \App\Models\KriteriaSeleksi::weightLabel($criterion['weight']) }}</small></td><td>{{ $criterion['score'] * $criterion['weight'] }}</td></tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot><tr><th>JUMLAH</th><th></th><th>{{ $totalWeight }}</th><th>{{ $totalWeighted }}</th></tr></tfoot>
                                </table>
                            </div>
                            <p class="formula-line">{{ $totalWeighted }} ÷ {{ $totalWeight }} = {{ str_replace('.', ',', (string) round($totalWeighted / max($totalWeight, 1), 2)) }} → dibulatkan menjadi <strong>{{ $application->skor_ai }}</strong></p>
                        </div>
                    @else
                        <p class="muted-text score-legacy-note">Analisis ini dibuat sebelum skor dihitung dengan bobot kriteria, sehingga skor totalnya masih penilaian langsung dari AI. Klik “Analisis ulang” untuk menghitung ulang dengan rumus berbobot.</p>
                    @endif
                    <h3>Skor per kriteria dan bukti</h3>
                    <div class="criteria-list">
                        @foreach ($application->hasil_analisis_ai['criteria'] ?? [] as $criterion)
                            <article class="criterion-card">
                                <div><strong>{{ $criterion['requirement'] }}</strong><span class="score-mini">{{ $criterion['score'] }}/100 @isset($criterion['weight'])· bobot {{ $criterion['weight'] }}@endisset</span></div>
                                <p>{{ $criterion['evidence'] }}</p>
                                @php($matched = \App\Services\GeminiCvScreeningService::isMatched($criterion))
                                <small class="{{ $matched ? 'evidence-found' : 'evidence-missing' }}">{{ $matched ? '✓ Bukti kecocokan ditemukan' : '• Bukti belum ditemukan' }}@if (! empty($criterion['mandatory'])) · <b>syarat wajib</b>@endif</small>
                            </article>
                        @endforeach
                    </div>
                    <div class="ai-strengths">
                        <div><h3>Kekuatan</h3><ul>@forelse ($application->hasil_analisis_ai['strengths'] ?? [] as $point)<li>{{ $point }}</li>@empty<li>Tidak ada kekuatan yang dirangkum.</li>@endforelse</ul></div>
                        <div><h3>Perlu diverifikasi</h3><ul>@forelse ($application->hasil_analisis_ai['gaps'] ?? [] as $point)<li>{{ $point }}</li>@empty<li>Tidak ada gap yang dirangkum.</li>@endforelse</ul></div>
                    </div>
                    <p class="ai-disclaimer">Analisis AI dapat keliru dan hanya merupakan rekomendasi. Verifikasi setiap bukti di CV; jangan gunakan skor sebagai keputusan otomatis.@if ($application->promptAi) Dianalisis dengan prompt AI versi {{ $application->promptAi->versi }} ({{ $application->promptAi->model_ai }}).@endif</p>
                @else
                    <div class="ai-empty"><span>✳</span><h3>Belum ada analisis CV</h3><p>CV baru dianalisis otomatis beberapa saat setelah lamaran masuk. Jika belum muncul atau analisis gagal, klik “Analisis dengan Gemini”.</p><small>Lihat riwayat proses di bawah untuk pesan kegagalan analisis otomatis.</small></div>
                @endif
            </section>
            <section class="panel-card cv-preview-card">
                <div class="panel-heading"><div><h2>CV kandidat</h2><p>{{ $cvViewable ? 'Dibaca langsung di halaman ini.' : 'File DOCX tidak dapat ditampilkan di browser. Silakan unduh untuk membacanya.' }}</p></div>
                    @if ($cvViewable)<a class="small-action" href="{{ route('hrd.applications.resume', $application) }}" target="_blank" rel="noopener">Buka layar penuh ↗</a>@endif
                </div>
                @if ($cvViewable)
                    <iframe class="cv-preview" src="{{ route('hrd.applications.resume', $application) }}#view=FitH" title="CV {{ $application->nama_lengkap }}"></iframe>
                    <p class="cv-preview-fallback">CV tidak tampil (misalnya di HP)? <a href="{{ route('hrd.applications.resume', $application) }}" target="_blank" rel="noopener">Buka CV di tab baru</a>.</p>
                @else
                    <a class="button button-outline" href="{{ route('hrd.applications.resume', [$application, 'unduh' => 1]) }}">Unduh CV <span aria-hidden="true">↓</span></a>
                @endif
            </section>
        </div>
        <aside class="review-aside">
            <section class="panel-card decision-card">
                <span class="eyebrow eyebrow-dark">KEPUTUSAN HRD</span><h2>Perbarui tahap seleksi</h2>
                <form action="{{ route('hrd.applications.status', $application) }}" method="POST" class="decision-form" data-confirm-status data-current-status="{{ $application->status }}" data-candidate="{{ $application->nama_lengkap }}" data-email="{{ $application->email }}" data-send-email="{{ $emailEnabled ? 'true' : 'false' }}" data-submit-once>@csrf @method('PUT')
                    <label for="status">Status kandidat</label>
                    <select id="status" name="status" required>@foreach ($statuses as $key => $label)<option value="{{ $key }}" @selected(old('status', $application->status) === $key)>{{ $label }}</option>@endforeach</select>
                    <small class="field-hint">Diterima adalah tahap akhir: kandidat diterima bekerja.</small>
                    <fieldset class="interview-fields" data-interview-fields>
                        <legend>Jadwal wawancara</legend>
                        <div class="interview-when">
                            <div><label for="interview_date">Tanggal</label><input id="interview_date" name="interview_date" type="date" min="{{ now()->toDateString() }}" value="{{ old('interview_date', $application->jadwal_wawancara?->toDateString()) }}"></div>
                            <div><label for="interview_time">Jam (WIB)</label><input id="interview_time" name="interview_time" type="time" value="{{ old('interview_time', $application->jadwal_wawancara?->format('H:i')) }}"></div>
                        </div>
                        @error('interview_date') <span class="field-error">{{ $message }}</span> @enderror
                        @error('interview_time') <span class="field-error">{{ $message }}</span> @enderror
                        <label for="interview_location">Tempat atau link</label>
                        <input id="interview_location" name="interview_location" type="text" maxlength="255" value="{{ old('interview_location', $application->lokasi_wawancara) }}" placeholder="Kantor Space & Shapes, Lt. 3 / https://meet.google.com/…">
                        @error('interview_location') <span class="field-error">{{ $message }}</span> @enderror
                        <small class="field-hint">Wajib diisi untuk status Wawancara. Jadwal tampil di email dan halaman lamaran kandidat.</small>
                    </fieldset>
                    <label for="note">Pesan untuk kandidat <span class="label-optional">(opsional)</span></label>
                    <textarea id="note" name="note" rows="4" maxlength="1000" placeholder="Pesan singkat kepada kandidat..." aria-describedby="note-hint">{{ old('note') }}</textarea>
                    <small id="note-hint" class="field-hint">Pesan ini tampil di email <em>dan</em> di halaman status lamaran kandidat. Jangan tulis catatan internal di sini.</small>
                    <button class="button button-primary button-full" type="submit" data-loading-text="Menyimpan…">{!! $emailEnabled ? 'Simpan &amp; kirim email' : 'Simpan status' !!} <span aria-hidden="true">→</span></button>
                </form>
                <p class="email-notice">{{ $emailEnabled ? 'Kandidat akan langsung menerima email berisi status baru, pesan di atas, dan tombol untuk membuka halaman lamarannya. Anda akan diminta konfirmasi dulu sebelum email dikirim.' : 'Pengiriman email sedang nonaktif, jadi kandidat tidak menerima pemberitahuan. Status tetap tersimpan.' }}</p>
            </section>
            <section class="panel-card internal-note-card">
                <span class="eyebrow eyebrow-dark">INTERNAL HRD</span><h2>Catatan hasil seleksi</h2>
                <form action="{{ route('hrd.applications.note', $application) }}" method="POST" class="decision-form" data-submit-once>@csrf @method('PUT')
                    <label for="internal_note">Catatan wawancara dan pertimbangan</label>
                    <textarea id="internal_note" name="internal_note" rows="4" maxlength="3000" data-autogrow placeholder="Contoh: komunikasi baik, bahasa Inggris lancar, ekspektasi gaji sesuai…">{{ old('internal_note', $application->catatan_hrd) }}</textarea>
                    @error('internal_note') <span class="field-error">{{ $message }}</span> @enderror
                    <small class="field-hint">Hanya terlihat oleh HRD, tidak dikirim ke kandidat. Dipakai juga untuk menilai apakah saran AI sesuai dengan hasil wawancara.</small>
                    <button class="button button-outline button-full" type="submit" data-loading-text="Menyimpan…">Simpan catatan</button>
                </form>
            </section>
            <section class="panel-card history-card">
                <h2>Riwayat rekrutmen</h2>
                <ol class="timeline">
                    @foreach ($application->histories as $history)
                        <li class="timeline-item">
                            <span class="timeline-dot {{ $history->jenis === 'screening' ? 'timeline-dot-ai' : '' }}"></span>
                            <div><strong>{{ $history->judul }}</strong><p>{{ $history->keterangan }}</p><small>{{ $history->dibuat_pada->format('d M Y, H:i') }}@if ($history->actor) · {{ $history->actor->nama }}@endif</small></div>
                        </li>
                    @endforeach
                </ol>
            </section>
        </aside>
    </div>
@endsection
