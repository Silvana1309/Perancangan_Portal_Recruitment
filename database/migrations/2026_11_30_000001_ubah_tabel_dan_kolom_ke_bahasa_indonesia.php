<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Renames the application tables and columns from English to Indonesian on a database that was created
 * before the rename. Data is kept as it is. A fresh install already gets the Indonesian names from the
 * earlier migrations, so there is nothing to do there.
 *
 * Laravel's own tables (sessions, cache, jobs, password_reset_tokens, ...) keep their standard names.
 */
return new class extends Migration
{
    /** Old table => [new table, [old column => new column]] */
    private const MAP = [
        'users' => ['pengguna', [
            'name' => 'nama',
            'email_verified_at' => 'email_terverifikasi_pada',
            'password' => 'kata_sandi',
            'remember_token' => 'token_ingat',
            'role' => 'peran',
            'phone' => 'no_telepon',
            'city' => 'domisili',
            'portfolio_url' => 'url_portofolio',
            'created_at' => 'dibuat_pada',
            'updated_at' => 'diperbarui_pada',
        ]],
        'vacancies' => ['lowongan', [
            'title' => 'judul',
            'department' => 'departemen',
            'location' => 'lokasi',
            'employment_type' => 'jenis_pekerjaan',
            'workplace' => 'sistem_kerja',
            'salary_range' => 'rentang_gaji',
            'description' => 'deskripsi',
            'requirements' => 'kriteria',
            'is_active' => 'aktif',
            'closes_at' => 'tanggal_tutup',
            'created_at' => 'dibuat_pada',
            'updated_at' => 'diperbarui_pada',
        ]],
        'job_applications' => ['lamaran', [
            'vacancy_id' => 'id_lowongan',
            'user_id' => 'id_pengguna',
            'full_name' => 'nama_lengkap',
            'phone' => 'no_telepon',
            'cover_letter' => 'surat_lamaran',
            'resume_path' => 'file_cv',
            'interview_at' => 'jadwal_wawancara',
            'interview_location' => 'lokasi_wawancara',
            'ai_score' => 'skor_ai',
            'ai_analysis' => 'hasil_analisis_ai',
            'created_at' => 'dibuat_pada',
            'updated_at' => 'diperbarui_pada',
        ]],
        'application_histories' => ['riwayat_lamaran', [
            'job_application_id' => 'id_lamaran',
            'user_id' => 'id_pengguna',
            'type' => 'jenis',
            'from_status' => 'status_awal',
            'to_status' => 'status_baru',
            'title' => 'judul',
            'description' => 'keterangan',
            'metadata' => 'data_tambahan',
            'created_at' => 'dibuat_pada',
            'updated_at' => 'diperbarui_pada',
        ]],
    ];

    /** Keys and indexes, written with the Indonesian names. */
    private const KEYS = [
        'pengguna' => ['unique' => [['email']], 'index' => [['peran']]],
        'lowongan' => ['unique' => [['slug']], 'index' => [['aktif']], 'json' => ['kriteria']],
        'lamaran' => [
            'unique' => [['id_lowongan', 'email']],
            'index' => [['status']],
            'foreign' => [['id_lowongan', 'lowongan', 'cascade'], ['id_pengguna', 'pengguna', 'set null']],
            'json' => ['hasil_analisis_ai'],
        ],
        'riwayat_lamaran' => [
            'index' => [['id_lamaran', 'dibuat_pada']],
            'foreign' => [['id_lamaran', 'lamaran', 'cascade'], ['id_pengguna', 'pengguna', 'set null']],
            'json' => ['data_tambahan'],
        ],
    ];

    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasTable('pengguna')) {
            $this->convert(toIndonesian: true);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pengguna') && ! Schema::hasTable('users')) {
            $this->convert(toIndonesian: false);
        }
    }

    private function convert(bool $toIndonesian): void
    {
        // [from table => [to table, [from column => to column]]]
        $plan = [];
        foreach (self::MAP as $old => [$new, $columns]) {
            $toIndonesian
                ? $plan[$old] = [$new, $columns]
                : $plan[$new] = [$old, array_flip($columns)];
        }

        // 1. Remove foreign keys first (they block renaming and dropping indexes), then indexes and JSON checks.
        foreach (array_keys($plan) as $table) {
            foreach (Schema::getForeignKeys($table) as $key) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropForeign($key['name']));
            }
        }
        foreach (array_keys($plan) as $table) {
            foreach (Schema::getIndexes($table) as $index) {
                if (! $index['primary']) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($index['name']));
                }
            }
            $this->dropJsonChecks($table);
        }

        // 2. Rename tables and columns.
        foreach ($plan as $from => [$to, $columns]) {
            Schema::rename($from, $to);
            Schema::table($to, function (Blueprint $blueprint) use ($columns) {
                foreach ($columns as $old => $new) {
                    $blueprint->renameColumn($old, $new);
                }
            });
        }

        // 3. Put the keys back under the new names (indexes before foreign keys that use them).
        $keys = $this->keysFor($toIndonesian);
        foreach ($keys as $table => $spec) {
            Schema::table($table, function (Blueprint $blueprint) use ($spec) {
                foreach ($spec['unique'] ?? [] as $columns) {
                    $blueprint->unique($columns);
                }
                foreach ($spec['index'] ?? [] as $columns) {
                    $blueprint->index($columns);
                }
            });
        }
        foreach ($keys as $table => $spec) {
            Schema::table($table, function (Blueprint $blueprint) use ($spec) {
                foreach ($spec['foreign'] ?? [] as [$column, $references, $onDelete]) {
                    $blueprint->foreign($column)->references('id')->on($references)->onDelete($onDelete);
                }
            });
            foreach ($spec['json'] ?? [] as $column) {
                $this->addJsonCheck($table, $column);
            }
        }
    }

    /**
     * KEYS uses the Indonesian names; going back, the same keys are rebuilt with the English names.
     */
    private function keysFor(bool $toIndonesian): array
    {
        if ($toIndonesian) {
            return self::KEYS;
        }

        $tables = [];
        $columns = [];
        foreach (self::MAP as $old => [$new, $map]) {
            $tables[$new] = $old;
            $columns[$new] = array_flip($map);
        }
        $column = fn (string $table, string $name): string => $columns[$table][$name] ?? $name;

        $keys = [];
        foreach (self::KEYS as $table => $spec) {
            $keys[$tables[$table]] = [
                'unique' => array_map(fn ($cols) => array_map(fn ($c) => $column($table, $c), $cols), $spec['unique'] ?? []),
                'index' => array_map(fn ($cols) => array_map(fn ($c) => $column($table, $c), $cols), $spec['index'] ?? []),
                'foreign' => array_map(fn ($f) => [$column($table, $f[0]), $tables[$f[1]], $f[2]], $spec['foreign'] ?? []),
                'json' => array_map(fn ($c) => $column($table, $c), $spec['json'] ?? []),
            ];
        }

        return $keys;
    }

    /**
     * MariaDB stores a JSON column as LONGTEXT with a CHECK (json_valid(...)) named after the column. A check that
     * belongs to the column itself disappears when the column is renamed (it cannot be dropped on its own, so the
     * attempt is skipped); a table-level check (the kind added back below) must be dropped before renaming. Either
     * way the check is added back for the new name afterwards.
     */
    private function dropJsonChecks(string $table): void
    {
        if (! $this->isMaria()) {
            return;
        }

        $checks = DB::select(
            'SELECT CONSTRAINT_NAME AS name FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            [$table],
        );

        foreach ($checks as $check) {
            try {
                DB::statement("ALTER TABLE `{$table}` DROP CONSTRAINT `{$check->name}`");
            } catch (QueryException) {
                // Column-level check: removed together with the old column definition during the rename.
            }
        }
    }

    private function addJsonCheck(string $table, string $column): void
    {
        if ($this->isMaria()) {
            DB::statement("ALTER TABLE `{$table}` ADD CONSTRAINT `{$column}` CHECK (json_valid(`{$column}`))");
        }
    }

    private function isMaria(): bool
    {
        $connection = DB::connection();

        return in_array($connection->getDriverName(), ['mysql', 'mariadb'], true) && $connection->isMaria();
    }
};
