<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->string('no_telepon', 30)->nullable()->after('email');
            $table->string('domisili', 100)->nullable()->after('no_telepon');
            $table->string('url_portofolio')->nullable()->after('domisili');
        });
    }

    public function down(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->dropColumn(['no_telepon', 'domisili', 'url_portofolio']);
        });
    }
};
