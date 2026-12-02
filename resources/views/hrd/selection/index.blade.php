@extends('layouts.hrd')

@section('title', 'Kriteria Seleksi — Dashboard HRD')
@section('page-title', 'Kriteria seleksi')

@section('content')
    <div class="hrd-page-title">
        <div><h1>Kriteria seleksi</h1><p>Atur kriteria dan bobot tiap lowongan, serta batas kategori skor CV. Semua perubahan langsung dipakai tanpa bantuan programmer.</p></div>
    </div>

    <section class="panel-card selection-section">
        <div class="panel-heading"><div><h2>Cara skor CV dihitung</h2><p>Skor total dihitung sistem, bukan ditebak AI, sehingga hasilnya bisa diperiksa ulang.</p></div></div>
        <ol class="scoring-steps">
            <li><strong>AI menilai tiap kriteria.</strong> Gemini membaca CV dan memberi skor untuk setiap kriteria lowongan:
                <ul class="rubric-list">
                    <li><b>100</b> bukti jelas dan sepenuhnya memenuhi kriteria</li>
                    <li><b>75</b> bukti jelas, memenuhi sebagian besar</li>
                    <li><b>50</b> ada bukti berkaitan, tidak langsung atau sebagian</li>
                    <li><b>25</b> hanya petunjuk lemah</li>
                    <li><b>0</b> tidak ada bukti di CV</li>
                </ul>
            </li>
            <li><strong>Sistem menghitung rata-rata berbobot.</strong> <span class="formula-line">Skor CV = Σ (skor kriteria × bobot) ÷ Σ bobot</span>, dibulatkan ke bilangan bulat. Hanya kriteria yang dinilai dari CV yang masuk rumus; kriteria “Wawancara” dinilai HRD saat wawancara. Kriteria dengan skor 50 ke atas ditandai “bukti ditemukan”, di bawah 50 “bukti belum ditemukan”.</li>
            <li><strong>Syarat wajib diperiksa.</strong> Jika kriteria bertanda <em>syarat wajib</em> skornya di bawah 50, kandidat ditandai “Tidak memenuhi syarat wajib” apa pun skor totalnya.</li>
            <li><strong>Skor dimasukkan ke kategori</strong> sesuai batas di bawah, sebagai saran untuk HRD. Keputusan tetap di tangan HRD.</li>
        </ol>
        <p class="field-hint">Contoh: kriteria A skor 100 bobot 5, kriteria B skor 50 bobot 3, kriteria C skor 0 bobot 2 → (500 + 150 + 0) ÷ 10 = <strong>65</strong>.</p>
    </section>

    <section class="panel-card selection-section">
        <div class="panel-heading"><div><h2>Kategori skor</h2><p>Menentukan label dan saran yang tampil di samping skor CV di seluruh dashboard HRD.</p></div></div>
        <form method="POST" action="{{ route('hrd.selection.categories') }}" class="category-form">
            @csrf @method('PUT')
            <div class="table-wrap">
                <table class="data-table category-table">
                    <thead><tr><th>KATEGORI</th><th>SKOR MINIMUM</th><th>SARAN UNTUK HRD</th><th>RENTANG</th></tr></thead>
                    <tbody>
                        @foreach ($categories as $index => $category)
                            <tr>
                                <td data-label="Kategori"><input name="categories[{{ $index }}][name]" value="{{ old("categories.$index.name", $category['name']) }}" maxlength="50" required aria-label="Nama kategori {{ $index + 1 }}"></td>
                                <td data-label="Skor minimum">
                                    @if ($loop->last)
                                        <input type="number" value="0" disabled aria-label="Skor minimum kategori terendah"><small class="table-subtitle">Selalu 0</small>
                                    @else
                                        <input type="number" name="categories[{{ $index }}][min]" value="{{ old("categories.$index.min", $category['min']) }}" min="1" max="100" required aria-label="Skor minimum {{ $category['name'] }}">
                                    @endif
                                </td>
                                <td data-label="Saran untuk HRD"><input name="categories[{{ $index }}][advice]" value="{{ old("categories.$index.advice", $category['advice']) }}" maxlength="150" required aria-label="Saran kategori {{ $index + 1 }}"></td>
                                <td data-label="Rentang"><span class="score-band score-band-{{ $category['key'] }}">{{ $category['range'] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="form-footer"><button type="submit" class="button button-primary">Simpan kategori skor <span aria-hidden="true">→</span></button></div>
        </form>
    </section>

    <section class="panel-card selection-section">
        <div class="panel-heading"><div><h2>Kriteria &amp; bobot per lowongan</h2><p>Bobot 1 = pelengkap sampai 5 = paling penting. Persentase menunjukkan porsi kriteria dalam skor CV; kriteria “Wawancara” tidak masuk skor.</p></div><a href="{{ route('hrd.vacancies.create') }}">＋ Lowongan baru</a></div>
        <div class="vacancy-criteria-grid">
            @forelse ($vacancies as $vacancy)
                @php($cvCriteria = $vacancy->kriteriaSeleksi->filter->isJudgedFromCv())
                @php($totalWeight = max($cvCriteria->sum('bobot'), 1))
                @php($sameWeights = $cvCriteria->count() > 2 && $cvCriteria->pluck('bobot')->unique()->count() === 1)
                <article class="vacancy-criteria-card">
                    <div class="vacancy-criteria-head">
                        <div><strong>{{ $vacancy->judul }}</strong><small class="table-subtitle">{{ $vacancy->departemen }} · <span class="{{ $vacancy->aktif ? 'evidence-found' : 'muted-text' }}">{{ $vacancy->aktif ? 'Aktif' : 'Ditutup' }}</span></small></div>
                        <a class="small-action" href="{{ route('hrd.vacancies.edit', $vacancy) }}#kriteria">Atur kriteria</a>
                    </div>
                    @if ($vacancy->kriteriaSeleksi->isEmpty())
                        <p class="evidence-missing">Belum ada kriteria. CV pelamar lowongan ini belum bisa dianalisis.</p>
                    @else
                        @if ($sameWeights)
                            <p class="criteria-tip">Semua kriteria berbobot sama. Beri bobot lebih tinggi untuk syarat utama (misalnya pengalaman minimal) dan pilih “Wawancara” untuk kriteria yang tidak terlihat di CV.</p>
                        @endif
                        <table class="data-table criteria-weight-table">
                            <thead><tr><th>KRITERIA</th><th>BOBOT · PORSI</th></tr></thead>
                            <tbody>
                                @foreach ($vacancy->kriteriaSeleksi as $criterion)
                                    <tr>
                                        <td>{{ $criterion->nama_kriteria }}@if ($criterion->syarat_wajib) <span class="criteria-chip criteria-chip-required">Wajib</span>@endif @unless ($criterion->isJudgedFromCv())<span class="criteria-chip">Wawancara</span>@endunless</td>
                                        <td class="criteria-weight-cell">@if ($criterion->isJudgedFromCv()){{ $criterion->bobot }} · {{ str_replace('.', ',', (string) round($criterion->bobot / $totalWeight * 100, 1)) }}%<small class="muted-text">{{ $weights[$criterion->bobot] ?? '' }}</small>@else<span class="muted-text">Tidak masuk skor CV</span>@endif</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </article>
            @empty
                <p class="panel-empty">Belum ada lowongan.</p>
            @endforelse
        </div>
        <p class="field-hint">Mengubah kriteria tidak mengubah skor yang sudah ada. Klik “Analisis ulang” di halaman kandidat untuk menilai ulang dengan kriteria terbaru.</p>
    </section>
@endsection
