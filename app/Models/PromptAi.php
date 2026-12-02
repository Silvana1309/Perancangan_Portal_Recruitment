<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

/**
 * A version of the CV screening prompt. The newest active version is the one sent to Gemini; placeholders in
 * {kurung kurawal} are filled in for each CV.
 */
class PromptAi extends Model
{
    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    public const PLACEHOLDERS = ['{posisi_dan_kriteria}', '{daftar_kriteria}', '{tanggal_hari_ini}'];

    protected $table = 'prompt_ai';

    protected $fillable = [
        'versi',
        'model_ai',
        'isi_prompt',
        'aktif',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'versi' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class, 'id_prompt_ai');
    }

    public static function active(): self
    {
        return self::query()->where('aktif', true)->orderByDesc('versi')->first()
            ?? throw new RuntimeException('Belum ada prompt AI yang aktif di tabel prompt_ai.');
    }

    /**
     * @param  array<string, string>  $values  placeholder => value
     */
    public function render(array $values): string
    {
        return strtr($this->isi_prompt, $values);
    }
}
