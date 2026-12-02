<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The score categories (Cocok / Cukup cocok / Kurang cocok) and their minimum scores, editable by HRD.
 * urutan 1 is the highest category; the lowest always starts at 0.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_skor', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('urutan')->unique();
            $table->string('nama_kategori', 50);
            $table->unsignedTinyInteger('skor_minimum');
            $table->string('saran', 150);
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
        });

        $now = now();

        DB::table('kategori_skor')->insert([
            ['urutan' => 1, 'nama_kategori' => 'Cocok', 'skor_minimum' => 75, 'saran' => 'Layak dilanjutkan ke wawancara', 'dibuat_pada' => $now, 'diperbarui_pada' => $now],
            ['urutan' => 2, 'nama_kategori' => 'Cukup cocok', 'skor_minimum' => 50, 'saran' => 'Pertimbangkan, periksa bagian yang kurang', 'dibuat_pada' => $now, 'diperbarui_pada' => $now],
            ['urutan' => 3, 'nama_kategori' => 'Kurang cocok', 'skor_minimum' => 0, 'saran' => 'Belum disarankan untuk posisi ini', 'dibuat_pada' => $now, 'diperbarui_pada' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_skor');
    }
};
