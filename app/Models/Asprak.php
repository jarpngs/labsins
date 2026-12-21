<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Asprak extends Authenticatable
{
    use Notifiable;

    protected $table = 'aspraks';

    protected $primaryKey = 'nim';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'nim',
        'nama_asprak',
        'mata_kuliah',
        'email',
        'password',
        'aktif',
        'email_verified_at',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'aktif' => 'boolean',
            'email_verified_at' => 'datetime',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'password';
    }

    public function getNameAttribute(): string
    {
        return $this->nama_asprak;
    }

    public function peminjamanDicatat(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'username', 'nim');
    }
}
