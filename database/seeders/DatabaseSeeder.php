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
                'title' => 'Senior Product Designer',
                'department' => 'Product & Design',
                'location' => 'Jakarta',
                'employment_type' => 'Full-time',
                'workplace' => 'Hybrid',
                'salary_range' => 'Rp 12–18 juta',
                'description' => 'Bantu kami merancang pengalaman digital yang sederhana, bermanfaat, dan menyenangkan bagi jutaan pengguna. Anda akan bekerja dekat dengan tim product dan engineering dari riset hingga peluncuran.',
                'requirements' => ['Pengalaman desain produk digital minimal 4 tahun', 'Mahir menggunakan Figma dan membuat prototipe interaktif', 'Memahami riset pengguna dan design system', 'Mampu berkomunikasi dan berkolaborasi lintas tim'],
            ],
            [
                'title' => 'Frontend Engineer',
                'department' => 'Engineering',
                'location' => 'Jakarta',
                'employment_type' => 'Full-time',
                'workplace' => 'Remote',
                'salary_range' => 'Rp 10–16 juta',
                'description' => 'Bangun antarmuka web yang cepat, aksesibel, dan mudah digunakan. Anda akan berkolaborasi dengan designer serta backend engineer untuk menghadirkan fitur yang berdampak.',
                'requirements' => ['Pengalaman JavaScript dan framework modern', 'Memahami HTML semantik, CSS, dan responsive design', 'Terbiasa menggunakan Git dan code review', 'Peduli pada performa dan aksesibilitas web'],
            ],
            [
                'title' => 'People & Culture Associate',
                'department' => 'People & Culture',
                'location' => 'Bandung',
                'employment_type' => 'Full-time',
                'workplace' => 'WFO',
                'salary_range' => 'Rp 7–10 juta',
                'description' => 'Jadilah bagian dari perjalanan karyawan dari hari pertama. Anda akan membantu proses rekrutmen, onboarding, dan berbagai inisiatif yang membangun budaya kerja positif.',
                'requirements' => ['Pengalaman 1–3 tahun di bidang HR atau rekrutmen', 'Komunikatif, terorganisir, dan berorientasi pada manusia', 'Mampu mengelola beberapa proses secara bersamaan', 'Mahir menggunakan Google Workspace atau Microsoft Office'],
            ],
            [
                'title' => 'Digital Marketing Specialist',
                'department' => 'Marketing',
                'location' => 'Jakarta',
                'employment_type' => 'Full-time',
                'workplace' => 'Hybrid',
                'salary_range' => 'Rp 8–12 juta',
                'description' => 'Kembangkan strategi pemasaran digital berbasis data untuk menjangkau lebih banyak talenta dan pelanggan. Peran ini mencakup kampanye, konten, dan optimasi performa.',
                'requirements' => ['Pengalaman menjalankan kampanye digital', 'Memahami SEO, media sosial, dan analitik', 'Terbiasa membaca data untuk menentukan strategi', 'Kreatif dan mampu menulis dalam Bahasa Indonesia yang baik'],
            ],
            [
                'title' => 'Backend Engineer',
                'department' => 'Engineering',
                'location' => 'Yogyakarta',
                'employment_type' => 'Full-time',
                'workplace' => 'Remote',
                'salary_range' => 'Rp 11–17 juta',
                'description' => 'Rancang dan kembangkan layanan backend yang aman serta andal. Anda akan membantu membentuk arsitektur layanan dan menjaga kualitas sistem seiring pertumbuhan produk.',
                'requirements' => ['Pengalaman membangun REST API', 'Memahami database relasional dan optimasi query', 'Menguasai salah satu bahasa backend modern', 'Terbiasa menulis test dan dokumentasi teknis'],
            ],
            [
                'title' => 'Business Development Intern',
                'department' => 'Business',
                'location' => 'Surabaya',
                'employment_type' => 'Part-time',
                'workplace' => 'Hybrid',
                'salary_range' => 'Uang saku kompetitif',
                'description' => 'Mulai karier Anda dengan membantu tim mengidentifikasi peluang baru, menyiapkan riset, dan menjaga hubungan baik dengan mitra bisnis.',
                'requirements' => ['Mahasiswa tingkat akhir atau lulusan baru', 'Tertarik pada bisnis dan pengembangan kemitraan', 'Mampu mengolah data dan membuat presentasi', 'Proaktif, teliti, dan senang belajar hal baru'],
            ],
        ];

        foreach ($vacancies as $vacancy) {
            Vacancy::updateOrCreate(
                ['slug' => Str::slug($vacancy['title'])],
                [...$vacancy, 'slug' => Str::slug($vacancy['title']), 'closes_at' => now()->addDays(30)->toDateString()],
            );
        }
    }
}
