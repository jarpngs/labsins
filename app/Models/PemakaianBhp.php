<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PemakaianBhp extends Model
{
    protected $table = 'pemakaian_bhp';

    protected $fillable = [
        'bahan_habis_pakai_id',
        'username',
        'nama_praktikan',
        'kegiatan',
        'jumlah',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'waktu_pemakaian' => 'datetime',
        ];
    }

    public function bahanHabisPakai(): BelongsTo
    {
        return $this->belongsTo(BahanHabisPakai::class);
    }

    public function asisten(): BelongsTo
    {
        return $this->belongsTo(Asisten::class, 'username', 'username');
    }
}
