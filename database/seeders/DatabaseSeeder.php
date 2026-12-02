<?php

namespace Database\Seeders;

use App\Models\Vacancy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $vacancies = [
            [
                'judul' => 'Senior Product Designer',
                'departemen' => 'Product & Design',
                'lokasi' => 'Jakarta',
                'jenis_pekerjaan' => 'Full-time',
                'sistem_kerja' => 'Hybrid',
                'rentang_gaji' => 'Rp 12–18 juta',
                'deskripsi' => 'Bantu kami merancang pengalaman digital yang sederhana, bermanfaat, dan menyenangkan bagi jutaan pengguna. Kamu akan bekerja dekat dengan tim product dan engineering dari riset hingga peluncuran.',
                'kriteria' => ['Pengalaman desain produk digital minimal 4 tahun', 'Mahir menggunakan Figma dan membuat prototipe interaktif', 'Memahami riset pengguna dan design system', 'Mampu berkomunikasi dan berkolaborasi lintas tim'],
            ],
            [
                'judul' => 'Frontend Engineer',
                'departemen' => 'Engineering',
                'lokasi' => 'Jakarta',
                'jenis_pekerjaan' => 'Full-time',
                'sistem_kerja' => 'Remote',
                'rentang_gaji' => 'Rp 10–16 juta',
                'deskripsi' => 'Bangun antarmuka web yang cepat, aksesibel, dan mudah digunakan. Kamu akan berkolaborasi dengan designer serta backend engineer untuk menghadirkan fitur yang berdampak.',
                'kriteria' => ['Pengalaman JavaScript dan framework modern', 'Memahami HTML semantik, CSS, dan responsive design', 'Terbiasa menggunakan Git dan code review', 'Peduli pada performa dan aksesibilitas web'],
            ],
            [
                'judul' => 'People & Culture Associate',
                'departemen' => 'People & Culture',
                'lokasi' => 'Bandung',
                'jenis_pekerjaan' => 'Full-time',
                'sistem_kerja' => 'WFO',
                'rentang_gaji' => 'Rp 7–10 juta',
                'deskripsi' => 'Jadilah bagian dari perjalanan karyawan dari hari pertama. Kamu akan membantu proses rekrutmen, onboarding, dan berbagai inisiatif yang membangun budaya kerja positif.',
                'kriteria' => ['Pengalaman 1–3 tahun di bidang HR atau rekrutmen', 'Komunikatif, terorganisir, dan berorientasi pada manusia', 'Mampu mengelola beberapa proses secara bersamaan', 'Mahir menggunakan Google Workspace atau Microsoft Office'],
            ],
            [
                'judul' => 'Digital Marketing Specialist',
                'departemen' => 'Marketing',
                'lokasi' => 'Jakarta',
                'jenis_pekerjaan' => 'Full-time',
                'sistem_kerja' => 'Hybrid',
                'rentang_gaji' => 'Rp 8–12 juta',
                'deskripsi' => 'Kembangkan strategi pemasaran digital berbasis data untuk menjangkau lebih banyak talenta dan pelanggan. Peran ini mencakup kampanye, konten, dan optimasi performa.',
                'kriteria' => ['Pengalaman menjalankan kampanye digital', 'Memahami SEO, media sosial, dan analitik', 'Terbiasa membaca data untuk menentukan strategi', 'Kreatif dan mampu menulis dalam Bahasa Indonesia yang baik'],
            ],
            [
                'judul' => 'Backend Engineer',
                'departemen' => 'Engineering',
                'lokasi' => 'Yogyakarta',
                'jenis_pekerjaan' => 'Full-time',
                'sistem_kerja' => 'Remote',
                'rentang_gaji' => 'Rp 11–17 juta',
                'deskripsi' => 'Rancang dan kembangkan layanan backend yang aman serta andal. Kamu akan membantu membentuk arsitektur layanan dan menjaga kualitas sistem seiring pertumbuhan produk.',
                'kriteria' => ['Pengalaman membangun REST API', 'Memahami database relasional dan optimasi query', 'Menguasai salah satu bahasa backend modern', 'Terbiasa menulis test dan dokumentasi teknis'],
            ],
            [
                'judul' => 'Business Development Intern',
                'departemen' => 'Business',
                'lokasi' => 'Surabaya',
                'jenis_pekerjaan' => 'Part-time',
                'sistem_kerja' => 'Hybrid',
                'rentang_gaji' => 'Uang saku kompetitif',
                'deskripsi' => 'Mulai kariermu dengan membantu tim mengidentifikasi peluang baru, menyiapkan riset, dan menjaga hubungan baik dengan mitra bisnis.',
                'kriteria' => ['Mahasiswa tingkat akhir atau lulusan baru', 'Tertarik pada bisnis dan pengembangan kemitraan', 'Mampu mengolah data dan membuat presentasi', 'Proaktif, teliti, dan senang belajar hal baru'],
            ],
        ];

        // Example weights: the first criterion of each vacancy is the most important one.
        $weights = [5, 4, 3, 3];

        foreach ($vacancies as $vacancy) {
            $criteria = $vacancy['kriteria'];
            unset($vacancy['kriteria']);

            $model = Vacancy::updateOrCreate(
                ['slug' => Str::slug($vacancy['judul'])],
                [...$vacancy, 'slug' => Str::slug($vacancy['judul']), 'tanggal_tutup' => now()->addDays(30)->toDateString()],
            );

            $model->saveKriteria(array_map(
                fn (string $name, int $index): array => ['nama_kriteria' => $name, 'bobot' => $weights[$index] ?? 3],
                $criteria,
                array_keys($criteria),
            ));
        }
    }
}
