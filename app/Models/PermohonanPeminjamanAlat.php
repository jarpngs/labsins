<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermohonanPeminjamanAlat extends Model
{
    protected $table = 'permohonan_peminjaman_alat';

    protected $fillable = ['permohonan_peminjaman_id', 'id_alat', 'jumlah'];

    protected function casts(): array
    {
        return ['jumlah' => 'integer'];
    }

    public function permohonanPeminjaman(): BelongsTo
    {
        return $this->belongsTo(PermohonanPeminjaman::class);
    }

    public function alat(): BelongsTo
    {
        return $this->belongsTo(AlatInventaris::class, 'id_alat', 'id_alat');
    }
}
