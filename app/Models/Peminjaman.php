<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Peminjaman extends Model
{
    protected $table = 'peminjaman';

    protected $fillable = [
        'username',
        'nama_peminjam',
        'nomor_hp',
        'keperluan',
        'tanggal_kembali',
        'pengingat_dikirim_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kembali' => 'date',
            'pengingat_dikirim_pada' => 'datetime',
        ];
    }

    public function alatDipinjam(): HasMany
    {
        return $this->hasMany(PeminjamanAlat::class);
    }

    public function asisten(): BelongsTo
    {
        return $this->belongsTo(Asisten::class, 'username', 'username');
    }

    public function asprak(): BelongsTo
    {
        return $this->belongsTo(Asprak::class, 'username', 'nim');
    }
}
