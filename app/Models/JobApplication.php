<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobApplication extends Model
{
    use HasFactory;

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $table = 'lamaran';

    protected $fillable = [
        'id_lowongan',
        'id_pengguna',
        'nama_lengkap',
        'email',
        'no_telepon',
        'surat_lamaran',
        'file_cv',
        'status',
        'jadwal_wawancara',
        'lokasi_wawancara',
        'catatan_hrd',
        'persetujuan_ai_pada',
        'skor_ai',
        'hasil_analisis_ai',
        'id_prompt_ai',
    ];

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class, 'id_lowongan');
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ApplicationHistory::class, 'id_lamaran')->latest();
    }

    /**
     * The prompt version the AI analysis was made with (NULL for analyses made before prompts were stored).
     */
    public function promptAi(): BelongsTo
    {
        return $this->belongsTo(PromptAi::class, 'id_prompt_ai');
    }

    protected function casts(): array
    {
        return [
            'skor_ai' => 'integer',
            'hasil_analisis_ai' => 'array',
            'jadwal_wawancara' => 'datetime',
            'persetujuan_ai_pada' => 'datetime',
        ];
    }

    /**
     * Interview schedule in plain Indonesian, e.g. "Senin, 24 November 2026 pukul 10.00 WIB".
     */
    public function interviewSchedule(): ?string
    {
        return $this->jadwal_wawancara
            ? $this->jadwal_wawancara->locale('id')->translatedFormat('l, j F Y').' pukul '.$this->jadwal_wawancara->format('H.i').' WIB'
            : null;
    }

    public function interviewLocationIsLink(): bool
    {
        return (bool) filter_var($this->lokasi_wawancara, FILTER_VALIDATE_URL)
            && preg_match('#^https?://#i', (string) $this->lokasi_wawancara);
    }
}
