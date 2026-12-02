<p>Halo {{ $application->nama_lengkap }},</p>

<p>Status lamaranmu untuk posisi <strong>{{ $application->vacancy->judul }}</strong> di Space &amp; Shapes diperbarui menjadi <strong>{{ $status }}</strong>.</p>

@if ($application->status === 'accepted')
    <p>Selamat! Kamu diterima untuk posisi ini. Tim kami akan segera menghubungimu untuk langkah selanjutnya.</p>
@endif

@if ($schedule)
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin: 16px 0; border: 1px solid #cfe2f6; border-radius: 8px; background: #eaf4ff;">
        <tr><td style="padding: 14px 18px; font-size: 14px; line-height: 1.6; color: #0f172a;">
            <strong>Jadwal wawancara</strong><br>
            {{ $schedule }}<br>
            Tempat/link: {{ $location }}
        </td></tr>
    </table>
@endif

@if ($note)
    <p>Pesan dari tim rekrutmen: {{ $note }}</p>
@endif

<p style="margin: 24px 0;">
    <a href="{{ $statusUrl }}" style="display: inline-block; padding: 11px 22px; border-radius: 8px; background: #1672d6; color: #ffffff; font-weight: 600; text-decoration: none;">Lihat status lamaran</a>
</p>

<p style="font-size: 13px; color: #475569;">Jika tombol tidak berfungsi, buka tautan ini: <a href="{{ $statusUrl }}">{{ $statusUrl }}</a></p>

<p>Salam,<br>Tim Space &amp; Shapes</p>
