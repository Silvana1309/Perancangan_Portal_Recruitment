<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lamaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_lowongan')->constrained('lowongan')->cascadeOnDelete();
            $table->string('nama_lengkap');
            $table->string('email');
            $table->string('no_telepon', 30);
            $table->text('surat_lamaran')->nullable();
            $table->string('file_cv');
            $table->string('status')->default('new');
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
            $table->unique(['id_lowongan', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lamaran');
    }
};
