<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationHistory extends Model
{
    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $table = 'riwayat_lamaran';

    protected $fillable = [
        'id_lamaran',
        'id_pengguna',
        'jenis',
        'status_awal',
        'status_baru',
        'judul',
        'keterangan',
        'data_tambahan',
    ];

    protected function casts(): array
    {
        return [
            'data_tambahan' => 'array',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(JobApplication::class, 'id_lamaran');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }
}
