@extends('layouts.hrd')

@section('title', 'Lowongan Kerja — Dashboard HRD')
@section('page-title', 'Lowongan kerja')

@section('content')
    <div class="hrd-page-title">
        <div><h1>Lowongan kerja</h1><p>Kelola posisi, persyaratan, dan publikasi lowongan.</p></div>
        <a class="button button-primary" href="{{ route('hrd.vacancies.create') }}">＋ Tambah lowongan</a>
    </div>
    <section class="panel-card">
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>POSISI</th><th>LOKASI</th><th>KANDIDAT</th><th>STATUS</th><th>BATAS LAMARAN</th><th></th></tr></thead>
                <tbody>
                    @forelse ($vacancies as $vacancy)
                        <tr>
                            <td><a class="table-title" href="{{ route('hrd.vacancies.edit', $vacancy) }}">{{ $vacancy->title }}</a><small class="table-subtitle">{{ $vacancy->department }} · {{ $vacancy->employment_type }}</small></td>
                            <td>{{ $vacancy->location }}<small class="table-subtitle">{{ $vacancy->workplace }}</small></td>
                            <td>{{ $vacancy->applications_count }}</td>
                            <td><span class="status-badge {{ $vacancy->is_active ? 'status-accepted' : 'status-rejected' }}">{{ $vacancy->is_active ? 'Aktif' : 'Ditutup' }}</span></td>
                            <td>{{ $vacancy->closes_at?->format('d M Y') ?? '—' }}</td>
                            <td class="table-actions">
                                <a class="small-action" href="{{ route('hrd.vacancies.edit', $vacancy) }}">Edit</a>
                                @if ($vacancy->is_active)
                                    <form action="{{ route('hrd.vacancies.close', $vacancy) }}" method="POST" onsubmit="return confirm('Tutup lowongan ini? Lamaran yang sudah masuk tetap tersimpan.')">@csrf @method('PUT')<button class="small-action small-action-danger" type="submit">Tutup</button></form>
                                @endif
                                <form action="{{ route('hrd.vacancies.destroy', $vacancy) }}" method="POST" data-confirm="{{ $vacancy->applications_count
                                    ? 'Hapus lowongan "'.$vacancy->title.'"? '.$vacancy->applications_count.' lamaran beserta CV kandidatnya ikut terhapus permanen. Jika hanya ingin berhenti menerima lamaran, pilih Tutup.'
                                    : 'Hapus lowongan "'.$vacancy->title.'" secara permanen?' }}" onsubmit="return confirm(this.dataset.confirm)">@csrf @method('DELETE')<button class="small-action small-action-danger" type="submit">Hapus</button></form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="panel-empty">Belum ada lowongan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $vacancies->links() }}</div>
    </section>
@endsection
