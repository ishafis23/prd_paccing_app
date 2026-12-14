<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Saklar buka/tutup web teknisi — baris tunggal. */
class WebAccessSetting extends Model
{
    protected $fillable = ['teknisi_buka', 'pesan'];

    protected $attributes = ['teknisi_buka' => true];

    protected function casts(): array
    {
        return ['teknisi_buka' => 'boolean'];
    }

    /** Pengaturan yang berlaku; belum pernah disimpan = terbuka. */
    public static function aktif(): self
    {
        return static::query()->first() ?? new static;
    }
}
