<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A score category such as "Cocok" with the minimum CV score it starts at. urutan 1 is the highest category.
 */
class KategoriSkor extends Model
{
    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $table = 'kategori_skor';

    protected $fillable = [
        'urutan',
        'nama_kategori',
        'skor_minimum',
        'saran',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'skor_minimum' => 'integer',
        ];
    }
}
