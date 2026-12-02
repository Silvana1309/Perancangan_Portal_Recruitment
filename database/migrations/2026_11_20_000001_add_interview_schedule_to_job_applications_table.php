<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lamaran', function (Blueprint $table) {
            // Local time (WIB) exactly as HRD entered it.
            $table->dateTime('jadwal_wawancara')->nullable()->after('status');
            $table->string('lokasi_wawancara')->nullable()->after('jadwal_wawancara');
        });
    }

    public function down(): void
    {
        Schema::table('lamaran', function (Blueprint $table) {
            $table->dropColumn(['jadwal_wawancara', 'lokasi_wawancara']);
        });
    }
};
