<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Selection criteria get their own table with a weight (bobot), so HRD manages them from the dashboard and the
 * CV score can be calculated from them. The old lowongan.kriteria JSON list is moved here and then dropped.
 */
return new class extends Migration
{
    public const DEFAULT_WEIGHT = 3;

    public function up(): void
    {
        Schema::create('kriteria_seleksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_lowongan')->constrained('lowongan')->cascadeOnDelete();
            $table->string('nama_kriteria', 300);
            $table->unsignedTinyInteger('bobot')->default(self::DEFAULT_WEIGHT);
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
            $table->index(['id_lowongan', 'urutan']);
        });

        if (! Schema::hasColumn('lowongan', 'kriteria')) {
            return;
        }

        foreach (DB::table('lowongan')->select('id', 'kriteria', 'dibuat_pada')->orderBy('id')->get() as $vacancy) {
            $names = array_values(array_filter(array_map('trim', (array) json_decode((string) $vacancy->kriteria, true))));

            foreach ($names as $index => $name) {
                DB::table('kriteria_seleksi')->insert([
                    'id_lowongan' => $vacancy->id,
                    'nama_kriteria' => mb_substr($name, 0, 300),
                    'bobot' => self::DEFAULT_WEIGHT,
                    'urutan' => $index + 1,
                    'dibuat_pada' => $vacancy->dibuat_pada ?? now(),
                    'diperbarui_pada' => now(),
                ]);
            }
        }

        $this->dropJsonCheck('lowongan', 'kriteria');

        Schema::table('lowongan', function (Blueprint $table) {
            $table->dropColumn('kriteria');
        });
    }

    public function down(): void
    {
        Schema::table('lowongan', function (Blueprint $table) {
            $table->json('kriteria')->nullable()->after('deskripsi');
        });

        foreach (DB::table('kriteria_seleksi')->orderBy('urutan')->get()->groupBy('id_lowongan') as $vacancyId => $rows) {
            DB::table('lowongan')->where('id', $vacancyId)->update([
                'kriteria' => json_encode($rows->pluck('nama_kriteria')->all(), JSON_UNESCAPED_UNICODE),
            ]);
        }

        Schema::dropIfExists('kriteria_seleksi');
    }

    /**
     * On MariaDB the earlier rename left a table-level CHECK named after the column, which blocks dropping it.
     */
    private function dropJsonCheck(string $table, string $column): void
    {
        if (DB::getDriverName() !== 'mysql' && DB::getDriverName() !== 'mariadb') {
            return;
        }

        $exists = DB::selectOne(
            'SELECT COUNT(*) AS total FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?',
            [$table, $column],
        );

        if ($exists && $exists->total > 0) {
            DB::statement("ALTER TABLE `{$table}` DROP CONSTRAINT `{$column}`");
        }
    }
};
