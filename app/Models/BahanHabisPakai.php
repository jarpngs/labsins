<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BahanHabisPakai extends Model
{
    protected $table = 'bahan_habis_pakai';

    protected $fillable = ['nama', 'satuan', 'stok', 'stok_minimum'];

    protected function casts(): array
    {
        return [
            'stok' => 'decimal:2',
            'stok_minimum' => 'decimal:2',
        ];
    }

    public function pemakaian(): HasMany
    {
        return $this->hasMany(PemakaianBhp::class);
    }
}
