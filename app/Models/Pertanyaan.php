<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tabel `pertanyaan`: pesan/pertanyaan dari pengunjung landing page.
 */
class Pertanyaan extends Model
{
    protected $table = 'pertanyaan';

    public const STATUS_BARU    = 'baru';
    public const STATUS_DIBALAS = 'dibalas';
    public const STATUS         = [self::STATUS_BARU, self::STATUS_DIBALAS];

    protected $fillable = ['nama', 'email', 'pertanyaan', 'balasan', 'status', 'dibalas_at'];

    protected function casts(): array
    {
        return ['dibalas_at' => 'datetime'];
    }

    public function scopeBaru($query)
    {
        return $query->where('status', self::STATUS_BARU);
    }
}
