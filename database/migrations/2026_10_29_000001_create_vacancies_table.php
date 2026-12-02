<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lowongan', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('slug')->unique();
            $table->string('departemen');
            $table->string('lokasi');
            $table->string('jenis_pekerjaan')->default('Full-time');
            $table->string('sistem_kerja')->default('Hybrid');
            $table->string('rentang_gaji')->nullable();
            $table->text('deskripsi');
            $table->boolean('aktif')->default(true)->index();
            $table->date('tanggal_tutup')->nullable();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lowongan');
    }
};
