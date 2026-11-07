<p>Halo {{ $application->full_name }},</p>

<p>Status lamaranmu untuk posisi <strong>{{ $application->vacancy->title }}</strong> di Space &amp; Shapes diperbarui menjadi <strong>{{ $status }}</strong>.</p>

@if ($note)
    <p>Pesan dari tim rekrutmen: {{ $note }}</p>
@endif

<p>Kamu dapat masuk ke akun pelamar untuk memeriksa riwayat proses seleksi.</p>

<p>Salam,<br>Tim Space &amp; Shapes</p>
