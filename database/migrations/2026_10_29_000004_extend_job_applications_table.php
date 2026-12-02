<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lamaran', function (Blueprint $table) {
            $table->foreignId('id_pengguna')->nullable()->after('id_lowongan')->constrained('pengguna')->nullOnDelete();
            $table->unsignedTinyInteger('skor_ai')->nullable()->after('status');
            $table->json('hasil_analisis_ai')->nullable()->after('skor_ai');
            $table->index('status');
        });

        Schema::create('riwayat_lamaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_lamaran')->constrained('lamaran')->cascadeOnDelete();
            $table->foreignId('id_pengguna')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->string('jenis');
            $table->string('status_awal')->nullable();
            $table->string('status_baru')->nullable();
            $table->string('judul');
            $table->text('keterangan')->nullable();
            $table->json('data_tambahan')->nullable();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
            $table->index(['id_lamaran', 'dibuat_pada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_lamaran');

        Schema::table('lamaran', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropConstrainedForeignId('id_pengguna');
            $table->dropColumn(['skor_ai', 'hasil_analisis_ai']);
        });
    }
};
