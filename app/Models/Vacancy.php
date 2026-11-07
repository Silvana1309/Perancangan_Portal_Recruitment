<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vacancy extends Model
{
    use HasFactory;

    public const EMPLOYMENT_TYPES = ['Full-time', 'Part-time'];

    public const WORKPLACES = ['WFO', 'WFH', 'Hybrid', 'Remote'];

    protected $fillable = [
        'title',
        'slug',
        'department',
        'location',
        'employment_type',
        'workplace',
        'salary_range',
        'description',
        'requirements',
        'is_active',
        'closes_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'closes_at' => 'date',
            'requirements' => 'array',
        ];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }
}
