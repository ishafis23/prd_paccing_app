<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Saklar buka/tutup akses web per bagian — baris tunggal. */
class WebAccessSetting extends Model
{
    public const BAGIAN = ['teknisi', 'portal', 'publik'];

    protected $fillable = ['teknisi_buka', 'portal_buka', 'publik_buka', 'pesan'];

    protected $attributes = ['teknisi_buka' => true, 'portal_buka' => true, 'publik_buka' => true];

    protected function casts(): array
    {
        return ['teknisi_buka' => 'boolean', 'portal_buka' => 'boolean', 'publik_buka' => 'boolean'];
    }

    /** Pengaturan yang berlaku; belum pernah disimpan = semua terbuka. */
    public static function aktif(): self
    {
        return static::query()->first() ?? new static;
    }
}
