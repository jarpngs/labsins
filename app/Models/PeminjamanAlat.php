<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PeminjamanAlat extends Model
{
    protected $table = 'peminjaman_alat';

    protected $fillable = ['peminjaman_id', 'id_alat', 'jumlah', 'dikembalikan_pada'];

    protected function casts(): array
    {
        return [
            'dikembalikan_pada' => 'datetime',
            'jumlah' => 'integer',
        ];
    }

    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class);
    }

    public function alat(): BelongsTo
    {
        return $this->belongsTo(AlatInventaris::class, 'id_alat', 'id_alat');
    }
}
