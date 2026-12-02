<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The app ran in UTC until 20 Nov 2026 and now runs in WIB (Asia/Jakarta).
 * Times the app wrote itself were UTC, so they move 7 hours forward. Applications imported from the
 * Google Form CSV (July 2026) already carry WIB times and are left as they are, as is jadwal_wawancara.
 *
 * This already ran on the live database while the tables still had English names; the names below are the
 * current ones, so a fresh install (which has no old UTC data anyway) finds the right tables.
 */
return new class extends Migration
{
    private const COLUMNS = [
        'pengguna' => ['dibuat_pada', 'diperbarui_pada', 'email_terverifikasi_pada'],
        'lowongan' => ['dibuat_pada', 'diperbarui_pada'],
        'lamaran' => ['dibuat_pada', 'diperbarui_pada'],
        'riwayat_lamaran' => ['dibuat_pada', 'diperbarui_pada'],
        'password_reset_tokens' => ['created_at'],
        'failed_jobs' => ['failed_at'],
    ];

    // First day the app itself wrote data; anything earlier came from the WIB import.
    private const APP_START = '2026-11-01 00:00:00';

    public function up(): void
    {
        $this->shift(7, self::APP_START);
    }

    public function down(): void
    {
        $this->shift(-7, '2026-11-01 07:00:00');
    }

    private function shift(int $hours, string $from): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return; // Only the live MySQL database holds old UTC data.
        }

        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $column) {
                DB::table($table)->where($column, '>=', $from)
                    ->update([$column => DB::raw("DATE_ADD(`{$column}`, INTERVAL {$hours} HOUR)")]);
            }
        }
    }
};
