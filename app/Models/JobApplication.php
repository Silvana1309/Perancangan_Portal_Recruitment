<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'vacancy_id',
        'user_id',
        'full_name',
        'email',
        'phone',
        'cover_letter',
        'resume_path',
        'status',
        'ai_score',
        'ai_analysis',
    ];

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ApplicationHistory::class)->latest();
    }

    protected function casts(): array
    {
        return [
            'ai_score' => 'integer',
            'ai_analysis' => 'array',
        ];
    }
}
