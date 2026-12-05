<?php

namespace App\Enums;

enum InfoKategori: string
{
    case Pengumuman = 'pengumuman';
    case Sop = 'sop';
    case Pembayaran = 'pembayaran';
    case Kontak = 'kontak';

    public function label(): string
    {
        return match ($this) {
            self::Pengumuman => 'Pengumuman',
            self::Sop => 'SOP / Panduan',
            self::Pembayaran => 'Pembayaran',
            self::Kontak => 'Kontak',
        };
    }
}
