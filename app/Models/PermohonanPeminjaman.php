<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PermohonanPeminjaman extends Model
{
    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    protected $table = 'permohonan_peminjaman';

    protected $fillable = [
        'nim',
        'nomor_hp',
        'nama_peminjam',
        'keperluan',
        'tanggal_kembali',
        'status',
        'ditinjau_oleh',
        'ditinjau_pada',
        'peminjaman_id',
    ];

    protected $attributes = [
        'status' => self::STATUS_MENUNGGU,
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kembali' => 'date',
            'ditinjau_pada' => 'datetime',
        ];
    }

    public function alatDiminta(): HasMany
    {
        return $this->hasMany(PermohonanPeminjamanAlat::class);
    }

    public function asistenPeninjau(): BelongsTo
    {
        return $this->belongsTo(Asisten::class, 'ditinjau_oleh', 'username');
    }

    public function asprakPeninjau(): BelongsTo
    {
        return $this->belongsTo(Asprak::class, 'ditinjau_oleh', 'nim');
    }

    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class);
    }
}
