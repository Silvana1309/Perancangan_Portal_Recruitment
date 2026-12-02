<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vacancy extends Model
{
    use HasFactory;

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    public const EMPLOYMENT_TYPES = ['Full-time', 'Part-time'];

    public const WORKPLACES = ['WFO', 'WFH', 'Hybrid', 'Remote'];

    protected $table = 'lowongan';

    protected $fillable = [
        'judul',
        'slug',
        'departemen',
        'lokasi',
        'jenis_pekerjaan',
        'sistem_kerja',
        'rentang_gaji',
        'deskripsi',
        'aktif',
        'tanggal_tutup',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'tanggal_tutup' => 'date',
        ];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class, 'id_lowongan');
    }

    public function kriteriaSeleksi(): HasMany
    {
        return $this->hasMany(KriteriaSeleksi::class, 'id_lowongan')->orderBy('urutan')->orderBy('id');
    }

    /**
     * Replaces the vacancy's criteria with the given rows, in this order.
     *
     * @param  array<int, array{nama_kriteria: string, bobot: int, dinilai_dari?: string, syarat_wajib?: bool}>  $criteria
     */
    public function saveKriteria(array $criteria): void
    {
        $this->kriteriaSeleksi()->delete();

        foreach (array_values($criteria) as $index => $criterion) {
            $this->kriteriaSeleksi()->create([
                'nama_kriteria' => $criterion['nama_kriteria'],
                'bobot' => $criterion['bobot'],
                'dinilai_dari' => $criterion['dinilai_dari'] ?? 'cv',
                'syarat_wajib' => $criterion['syarat_wajib'] ?? false,
                'urutan' => $index + 1,
            ]);
        }

        $this->unsetRelation('kriteriaSeleksi');
    }

    /**
     * Open for applications: active and not past its closing date.
     */
    public function isOpen(): bool
    {
        return $this->aktif && (! $this->tanggal_tutup || $this->tanggal_tutup->isToday() || $this->tanggal_tutup->isFuture());
    }
}
