<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One selection criterion of a vacancy. bobot (1-5) says how much it counts towards the CV score.
 */
class KriteriaSeleksi extends Model
{
    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    public const WEIGHTS = [
        1 => 'Pelengkap',
        2 => 'Cukup penting',
        3 => 'Penting',
        4 => 'Sangat penting',
        5 => 'Paling penting',
    ];

    /** Where a criterion is judged: only 'cv' criteria are sent to the AI and count towards the CV score. */
    public const SOURCES = [
        'cv' => 'CV (dinilai AI)',
        'wawancara' => 'Wawancara (dinilai HRD)',
    ];

    public const MAX_PER_VACANCY = 15;

    protected $table = 'kriteria_seleksi';

    protected $fillable = [
        'id_lowongan',
        'nama_kriteria',
        'bobot',
        'dinilai_dari',
        'syarat_wajib',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'bobot' => 'integer',
            'urutan' => 'integer',
            'syarat_wajib' => 'boolean',
        ];
    }

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class, 'id_lowongan');
    }

    public static function weightLabel(int $weight): string
    {
        return self::WEIGHTS[$weight] ?? (string) $weight;
    }

    public function isJudgedFromCv(): bool
    {
        return $this->dinilai_dari !== 'wawancara';
    }
}
