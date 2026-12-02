@extends('layouts.app')

@section('title', 'Kebijakan Privasi — Space & Shapes')

@section('content')
    <section class="container privacy-page">
        <a class="back-link" href="{{ route('vacancies.index') }}">← Kembali ke lowongan</a>
        <h1>Kebijakan privasi portal rekrutmen</h1>
        <p class="privacy-lead">Halaman ini menjelaskan data apa yang dikumpulkan saat kamu membuat akun dan melamar di portal rekrutmen Space &amp; Shapes, untuk apa data itu dipakai, dan siapa yang dapat melihatnya.</p>

        <h2>Data yang dikumpulkan</h2>
        <ul>
            <li><strong>Akun pelamar:</strong> nama, alamat email, kata sandi (disimpan sebagai hash, bukan teks aslinya), serta nomor telepon, domisili, dan tautan portofolio jika kamu mengisinya di profil.</li>
            <li><strong>Lamaran:</strong> file CV (PDF atau DOCX), nomor telepon, pesan untuk tim, posisi yang dilamar, dan waktu kamu menyetujui analisis CV dengan AI.</li>
            <li><strong>Proses seleksi:</strong> status lamaran, jadwal wawancara, pesan dari HRD, serta hasil analisis CV.</li>
        </ul>

        <h2>Untuk apa data dipakai</h2>
        <p>Data hanya dipakai untuk proses rekrutmen Space &amp; Shapes: meninjau lamaran, menghubungimu, mengatur wawancara, dan mengirim pemberitahuan status lamaran melalui email.</p>

        <h2>Analisis CV dengan AI (Google Gemini)</h2>
        <p>Setelah kamu menyetujuinya di form lamaran, isi CV-mu dikirim ke layanan Google Gemini untuk dinilai terhadap kriteria seleksi lowongan. Hasilnya berupa skor dan bukti per kriteria yang membantu tim HRD membaca CV lebih cepat. Hasil AI hanya saran: keputusan seleksi selalu dibuat oleh HRD, yang juga membaca CV-mu secara langsung. Tanpa persetujuan ini lamaran tidak dapat dikirim melalui portal.</p>

        <h2>Siapa yang dapat melihat data</h2>
        <p>Data lamaran dan CV hanya dapat dibuka oleh tim HRD Space &amp; Shapes yang masuk dengan akun HRD dan verifikasi dua langkah. Kamu dapat melihat lamaran dan statusmu sendiri di menu Lamaran saya. CV tidak dapat dibuka tanpa login.</p>

        <h2>Penyimpanan dan penghapusan</h2>
        <p>Data disimpan selama proses rekrutmen berlangsung. Jika sebuah lowongan dihapus, seluruh lamaran dan file CV untuk lowongan tersebut ikut dihapus. Kamu dapat mengubah data profil kapan saja di halaman Profil, dan dapat meminta penghapusan lamaran dengan menghubungi tim HRD Space &amp; Shapes.</p>

        <p class="privacy-updated">Terakhir diperbarui {{ \Illuminate\Support\Carbon::create(2026, 12, 2)->translatedFormat('d F Y') }}.</p>
    </section>
@endsection
