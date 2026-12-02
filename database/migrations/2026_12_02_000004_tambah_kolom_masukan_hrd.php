<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Masukan HRD Space & Shapes (review 2 Des 2026):
 * - kriteria_seleksi.dinilai_dari: 'cv' dinilai AI dari CV dan masuk rumus skor; 'wawancara' (mis. "Active personality")
 *   hanya dinilai HRD saat wawancara.
 * - kriteria_seleksi.syarat_wajib: jika skornya di bawah 50, kandidat ditandai "Tidak memenuhi syarat wajib".
 * - lamaran.persetujuan_ai_pada: kapan pelamar menyetujui CV-nya dianalisis Google Gemini.
 * - lamaran.catatan_hrd: catatan internal HRD (hasil wawancara), tidak dikirim ke kandidat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kriteria_seleksi', function (Blueprint $table) {
            $table->string('dinilai_dari', 10)->default('cv')->after('bobot');
            $table->boolean('syarat_wajib')->default(false)->after('dinilai_dari');
        });

        Schema::table('lamaran', function (Blueprint $table) {
            $table->timestamp('persetujuan_ai_pada')->nullable()->after('file_cv');
            $table->text('catatan_hrd')->nullable()->after('lokasi_wawancara');
        });
    }

    public function down(): void
    {
        Schema::table('kriteria_seleksi', function (Blueprint $table) {
            $table->dropColumn(['dinilai_dari', 'syarat_wajib']);
        });

        Schema::table('lamaran', function (Blueprint $table) {
            $table->dropColumn(['persetujuan_ai_pada', 'catatan_hrd']);
        });
    }
};
