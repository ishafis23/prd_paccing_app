<?php

namespace App\Models;

use App\Enums\InfoKategori;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Info/pengumuman untuk aplikasi teknisi, dikelola admin (Manajemen → Info Aplikasi). */
class InfoAplikasi extends Model
{
    protected $table = 'info_aplikasis';

    protected $fillable = ['judul', 'isi', 'gambar', 'kategori', 'urutan', 'aktif', 'berlaku_sampai', 'dicatat_oleh'];

    protected function casts(): array
    {
        return [
            'kategori' => InfoKategori::class,
            'aktif' => 'boolean',
            'berlaku_sampai' => 'date',
        ];
    }

    /** Aktif dan belum kedaluwarsa. */
    public function scopeTayang(Builder $query): Builder
    {
        return $query->where('aktif', true)
            ->where(fn (Builder $q) => $q->whereNull('berlaku_sampai')->orWhereDate('berlaku_sampai', '>=', today()));
    }

    public function scopeTerurut(Builder $query): Builder
    {
        return $query->orderBy('urutan')->orderByDesc('id');
    }
}
