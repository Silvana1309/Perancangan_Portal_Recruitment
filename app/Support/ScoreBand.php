<?php

namespace App\Support;

use App\Models\KategoriSkor;
use Illuminate\Support\Facades\Schema;

/**
 * Turns a 0-100 CV score into a plain label, so HRD does not have to guess whether 45 is good or bad.
 * The categories and their minimum scores come from the kategori_skor table, which HRD edits on the
 * "Kriteria seleksi" page. The label comes from the score itself, so it always matches the number shown next to it.
 */
class ScoreBand
{
    /** Used only when the kategori_skor table is empty or missing. */
    public const DEFAULTS = [
        ['min' => 75, 'label' => 'Cocok', 'advice' => 'Layak dilanjutkan ke wawancara'],
        ['min' => 50, 'label' => 'Cukup cocok', 'advice' => 'Pertimbangkan, periksa bagian yang kurang'],
        ['min' => 0, 'label' => 'Kurang cocok', 'advice' => 'Belum disarankan untuk posisi ini'],
    ];

    // The page colours follow the position of the category, from best to worst.
    private const KEYS = ['high', 'medium', 'low'];

    private static array $cache = [];

    /**
     * @return array<int, array{min: int, key: string, label: string, advice: string, range: string}>
     */
    public static function all(): array
    {
        // Loaded once per request; the key changes with each new application instance (e.g. each test).
        $key = spl_object_id(app());

        if (! array_key_exists($key, self::$cache)) {
            self::$cache = [];
        }

        return self::$cache[$key] ??= (function (): array {
            $rows = Schema::hasTable('kategori_skor')
                ? KategoriSkor::query()->orderBy('urutan')->get()
                    ->map(fn (KategoriSkor $row): array => ['min' => $row->skor_minimum, 'label' => $row->nama_kategori, 'advice' => $row->saran])
                    ->all()
                : [];

            $bands = $rows === [] ? self::DEFAULTS : $rows;
            $upper = 100;

            foreach ($bands as $index => $band) {
                $bands[$index] += [
                    'key' => self::KEYS[$index] ?? 'low',
                    'range' => $band['min'].'–'.$upper,
                ];
                $upper = $band['min'] - 1;
            }

            return $bands;
        })();
    }

    /**
     * Call after the categories are changed so the same request does not keep the old ones.
     */
    public static function forget(): void
    {
        self::$cache = [];
    }

    /**
     * @return array{min: int, key: string, label: string, advice: string, range: string}
     */
    public static function for(int $score): array
    {
        $bands = self::all();

        foreach ($bands as $band) {
            if ($score >= $band['min']) {
                return $band;
            }
        }

        return $bands[array_key_last($bands)];
    }
}
