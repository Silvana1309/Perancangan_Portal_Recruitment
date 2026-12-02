@extends('layouts.hrd')

@section('title', ($vacancy->exists ? 'Ubah Lowongan' : 'Buat Lowongan').' — Dashboard HRD')
@section('page-title', 'Lowongan kerja')

@section('content')
    <div class="hrd-page-title">
        <div><a class="back-link" href="{{ route('hrd.vacancies.index') }}">← Kembali ke lowongan</a><h1>{{ $vacancy->exists ? 'Ubah lowongan' : 'Buat lowongan baru' }}</h1><p>Lengkapi detail posisi dan kriteria kandidat.</p></div>
    </div>
    <form class="panel-card hrd-form" method="POST" action="{{ $vacancy->exists ? route('hrd.vacancies.update', $vacancy) : route('hrd.vacancies.store') }}">
        @csrf
        @if ($vacancy->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="form-field"><label for="title">Nama posisi *</label><input id="title" name="title" value="{{ old('title', $vacancy->judul) }}" required maxlength="150">@error('title')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="form-field"><label for="department">Departemen *</label><input id="department" name="department" value="{{ old('department', $vacancy->departemen) }}" required maxlength="100">@error('department')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="form-field"><label for="location">Lokasi *</label><input id="location" name="location" value="{{ old('location', $vacancy->lokasi) }}" required maxlength="100">@error('location')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="form-field"><label for="employment_type">Tipe pekerjaan *</label><select id="employment_type" name="employment_type" required>@foreach (\App\Models\Vacancy::EMPLOYMENT_TYPES as $type)<option value="{{ $type }}" @selected(old('employment_type', $vacancy->jenis_pekerjaan ?: 'Full-time') === $type)>{{ $type }}</option>@endforeach</select></div>
            <div class="form-field"><label for="workplace">Sistem kerja *</label><select id="workplace" name="workplace" required>@foreach (\App\Models\Vacancy::WORKPLACES as $type)<option value="{{ $type }}" @selected(old('workplace', $vacancy->sistem_kerja ?: 'Hybrid') === $type)>{{ $type }}</option>@endforeach</select></div>
            <div class="form-field"><label for="salary_range">Kisaran gaji</label><input id="salary_range" name="salary_range" value="{{ old('salary_range', $vacancy->rentang_gaji) }}" maxlength="100"></div>
            <div class="form-field"><label for="closes_at">Batas lamaran</label><input id="closes_at" name="closes_at" type="date" value="{{ old('closes_at', $vacancy->tanggal_tutup?->format('Y-m-d')) }}"></div>
            <div class="form-field form-field-wide"><label for="description">Deskripsi pekerjaan * <small class="label-optional">— sapa pelamar dengan “kamu”, sama seperti bagian lain portal</small></label><textarea id="description" name="description" rows="5" required>{{ old('description', $vacancy->deskripsi) }}</textarea>@error('description')<small class="field-error">{{ $message }}</small>@enderror</div>
            @php
                $criteriaRows = old('criteria', $vacancy->exists
                    ? $vacancy->kriteriaSeleksi->map(fn ($criterion) => ['name' => $criterion->nama_kriteria, 'weight' => $criterion->bobot, 'source' => $criterion->dinilai_dari, 'required' => $criterion->syarat_wajib])->all()
                    : []);
                // Always offer a couple of empty rows, so criteria can be added even without JavaScript.
                $criteriaRows = array_values(array_merge($criteriaRows, array_fill(0, max(2, 3 - count($criteriaRows)), ['name' => '', 'weight' => 3, 'source' => 'cv', 'required' => false])));
            @endphp
            <fieldset class="form-field form-field-wide criteria-editor" id="kriteria" data-criteria-editor data-max="{{ \App\Models\KriteriaSeleksi::MAX_PER_VACANCY }}">
                <legend>Kriteria seleksi * <small>— kriteria “CV” dinilai AI satu per satu dari CV kandidat</small></legend>
                <p class="field-hint">Bobot menentukan seberapa besar pengaruh kriteria terhadap skor CV. Skor CV = (jumlah skor kriteria × bobot) ÷ jumlah bobot, hanya dari kriteria yang dinilai dari CV. Pilih “Wawancara” untuk hal yang tidak terlihat di CV (misalnya kepribadian atau kefasihan berbicara). Centang “Syarat wajib” jika kandidat harus memenuhinya; tanpa bukti di CV kandidat ditandai <em>Tidak memenuhi syarat wajib</em> apa pun skornya. Tulis kriteria singkat dan spesifik, disarankan maksimal 150 karakter. Baris yang dikosongkan tidak disimpan.</p>
                <div class="criteria-rows" data-criteria-rows>
                    @foreach ($criteriaRows as $index => $row)
                        <div class="criteria-row" data-criteria-row>
                            <span class="criteria-number" aria-hidden="true">{{ $index + 1 }}</span>
                            <div class="criteria-name">
                                <textarea name="criteria[{{ $index }}][name]" rows="1" maxlength="300" data-criteria-name data-autogrow placeholder="Contoh: Pengalaman Account Executive minimal 1 tahun" aria-label="Nama kriteria {{ $index + 1 }}">{{ $row['name'] ?? '' }}</textarea>
                                <small class="criteria-count" data-criteria-count aria-live="polite"></small>
                            </div>
                            <select name="criteria[{{ $index }}][weight]" data-criteria-weight aria-label="Bobot kriteria {{ $index + 1 }}">
                                @foreach (\App\Models\KriteriaSeleksi::WEIGHTS as $weight => $label)
                                    <option value="{{ $weight }}" @selected((int) ($row['weight'] ?? 3) === $weight)>Bobot {{ $weight }} · {{ $label }}</option>
                                @endforeach
                            </select>
                            <select name="criteria[{{ $index }}][source]" data-criteria-source aria-label="Kriteria {{ $index + 1 }} dinilai dari">
                                @foreach (\App\Models\KriteriaSeleksi::SOURCES as $source => $label)
                                    <option value="{{ $source }}" @selected(($row['source'] ?? 'cv') === $source)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <label class="criteria-required"><input type="checkbox" name="criteria[{{ $index }}][required]" value="1" data-criteria-required @checked(! empty($row['required']))> Syarat wajib</label>
                            <button type="button" class="small-action small-action-danger" data-criteria-remove>Hapus</button>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="small-action" data-criteria-add>＋ Tambah kriteria</button>
                @error('criteria')<small class="field-error">{{ $message }}</small>@enderror
                @error('criteria.*')<small class="field-error">{{ $message }}</small>@enderror
            </fieldset>
            <label class="form-checkbox"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $vacancy->exists ? $vacancy->aktif : true))> Publikasikan lowongan dan terima lamaran</label>
        </div>
        <div class="form-footer"><a href="{{ route('hrd.vacancies.index') }}">Batal</a><button type="submit" class="button button-primary">{{ $vacancy->exists ? 'Simpan perubahan' : 'Buat lowongan' }} <span aria-hidden="true">→</span></button></div>
    </form>
@endsection
