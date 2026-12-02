Halo {!! $application->nama_lengkap !!},

Status lamaranmu untuk posisi {!! $application->vacancy->judul !!} di Space & Shapes diperbarui menjadi {!! $status !!}.
@if ($application->status === 'accepted')

Selamat! Kamu diterima untuk posisi ini. Tim kami akan segera menghubungimu untuk langkah selanjutnya.
@endif
@if ($schedule)

Jadwal wawancara: {!! $schedule !!}
Tempat/link: {!! $location !!}
@endif
@if ($note)

Pesan dari tim rekrutmen: {!! $note !!}
@endif

Lihat status lamaran: {!! $statusUrl !!}

Salam,
Tim Space & Shapes
