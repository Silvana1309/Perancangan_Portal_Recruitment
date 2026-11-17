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
            <div class="form-field"><label for="title">Nama posisi *</label><input id="title" name="title" value="{{ old('title', $vacancy->title) }}" required maxlength="150">@error('title')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="form-field"><label for="department">Departemen *</label><input id="department" name="department" value="{{ old('department', $vacancy->department) }}" required maxlength="100">@error('department')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="form-field"><label for="location">Lokasi *</label><input id="location" name="location" value="{{ old('location', $vacancy->location) }}" required maxlength="100">@error('location')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="form-field"><label for="employment_type">Tipe pekerjaan *</label><select id="employment_type" name="employment_type" required>@foreach (\App\Models\Vacancy::EMPLOYMENT_TYPES as $type)<option value="{{ $type }}" @selected(old('employment_type', $vacancy->employment_type ?: 'Full-time') === $type)>{{ $type }}</option>@endforeach</select></div>
            <div class="form-field"><label for="workplace">Sistem kerja *</label><select id="workplace" name="workplace" required>@foreach (\App\Models\Vacancy::WORKPLACES as $type)<option value="{{ $type }}" @selected(old('workplace', $vacancy->workplace ?: 'Hybrid') === $type)>{{ $type }}</option>@endforeach</select></div>
            <div class="form-field"><label for="salary_range">Kisaran gaji</label><input id="salary_range" name="salary_range" value="{{ old('salary_range', $vacancy->salary_range) }}" maxlength="100"></div>
            <div class="form-field"><label for="closes_at">Batas lamaran</label><input id="closes_at" name="closes_at" type="date" value="{{ old('closes_at', $vacancy->closes_at?->format('Y-m-d')) }}"></div>
            <div class="form-field form-field-wide"><label for="description">Deskripsi pekerjaan *</label><textarea id="description" name="description" rows="5" required>{{ old('description', $vacancy->description) }}</textarea>@error('description')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="form-field form-field-wide"><label for="requirements_text">Kriteria posisi * <small>— satu kriteria per baris</small></label><textarea id="requirements_text" name="requirements_text" rows="6" required>{{ old('requirements_text', implode("\n", $vacancy->requirements ?? [])) }}</textarea>@error('requirements_text')<small class="field-error">{{ $message }}</small>@enderror</div>
            <label class="form-checkbox"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $vacancy->exists ? $vacancy->is_active : true))> Publikasikan lowongan dan terima lamaran</label>
        </div>
        <div class="form-footer"><a href="{{ route('hrd.vacancies.index') }}">Batal</a><button type="submit" class="button button-primary">{{ $vacancy->exists ? 'Simpan perubahan' : 'Buat lowongan' }} <span aria-hidden="true">→</span></button></div>
    </form>
@endsection
