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
            <table class="data-table table-stack vacancy-table">
                <thead><tr><th>POSISI</th><th>LOKASI</th><th>KANDIDAT</th><th>STATUS</th><th>BATAS LAMARAN</th><th><span class="visually-hidden">Aksi</span></th></tr></thead>
                <tbody>
                    @forelse ($vacancies as $vacancy)
                        <tr>
                            <td><a class="table-title" href="{{ route('hrd.vacancies.edit', $vacancy) }}">{{ $vacancy->judul }}</a><small class="table-subtitle">{{ $vacancy->departemen }} · {{ $vacancy->jenis_pekerjaan }}</small></td>
                            <td data-label="Lokasi"><span class="cell-value">{{ $vacancy->lokasi }}<small class="table-subtitle">{{ $vacancy->sistem_kerja }}</small></span></td>
                            <td data-label="Kandidat">{{ $vacancy->applications_count }}</td>
                            <td data-label="Status"><span class="status-badge {{ $vacancy->aktif ? 'status-accepted' : 'status-rejected' }}">{{ $vacancy->aktif ? 'Aktif' : 'Ditutup' }}</span></td>
                            <td data-label="Batas lamaran">{{ $vacancy->tanggal_tutup?->format('d M Y') ?? '—' }}</td>
                            <td class="table-actions">
                                <a class="button button-outline button-small" href="{{ route('hrd.vacancies.edit', $vacancy) }}">Edit</a>
                                <details class="action-menu">
                                    <summary class="action-menu-toggle" aria-label="Aksi lain untuk {{ $vacancy->judul }}">⋯</summary>
                                    <div class="action-menu-list">
                                        @if ($vacancy->aktif)
                                            <form action="{{ route('hrd.vacancies.close', $vacancy) }}" method="POST" data-confirm="{{ 'Tutup lowongan "'.$vacancy->judul.'"?'."\n\n".'Lowongan tidak lagi menerima lamaran. '.$vacancy->applications_count.' lamaran yang sudah masuk tetap tersimpan.' }}" onsubmit="return confirm(this.dataset.confirm)">@csrf @method('PUT')<button type="submit">Tutup lowongan<small>Berhenti menerima lamaran, data tetap ada</small></button></form>
                                        @endif
                                        <form action="{{ route('hrd.vacancies.destroy', $vacancy) }}" method="POST" data-confirm="{{ $vacancy->applications_count
                                            ? 'Hapus lowongan "'.$vacancy->judul.'" secara permanen?'."\n\n".$vacancy->applications_count.' lamaran beserta CV kandidatnya ikut terhapus dan tidak bisa dikembalikan. Jika hanya ingin berhenti menerima lamaran, pilih Tutup lowongan.'
                                            : 'Hapus lowongan "'.$vacancy->judul.'" secara permanen? Belum ada lamaran untuk lowongan ini.' }}" onsubmit="return confirm(this.dataset.confirm)">@csrf @method('DELETE')<button type="submit" class="action-danger">Hapus lowongan<small>{{ $vacancy->applications_count ? $vacancy->applications_count.' lamaran ikut terhapus' : 'Permanen' }}</small></button></form>
                                    </div>
                                </details>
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
