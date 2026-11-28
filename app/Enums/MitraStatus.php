<?php

namespace App\Enums;

/** Status kemitraan teknisi (dev-plan/mitra/00 §4.1, bagan kerja langkah 1–5 + evaluasi). */
enum MitraStatus: string
{
    case Pendaftaran = 'pendaftaran';
    case PerbaikanBerkas = 'perbaikan_berkas';
    case Seleksi = 'seleksi';
    case Training = 'training';
    case UjiKerja = 'uji_kerja';
    case Aktif = 'aktif';
    case Pembinaan = 'pembinaan';
    case Dinonaktifkan = 'dinonaktifkan';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Pendaftaran => 'Pendaftaran Baru',
            self::PerbaikanBerkas => 'Perbaikan Berkas',
            self::Seleksi => 'Seleksi & Uji',
            self::Training => 'Training',
            self::UjiKerja => 'Uji Kerja Terbimbing',
            self::Aktif => 'Mitra Aktif',
            self::Pembinaan => 'Pembinaan',
            self::Dinonaktifkan => 'Dinonaktifkan',
            self::Ditolak => 'Belum Diterima',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pendaftaran => 'info',
            self::PerbaikanBerkas, self::Pembinaan => 'warning',
            self::Seleksi, self::Training, self::UjiKerja => 'primary',
            self::Aktif => 'success',
            self::Dinonaktifkan, self::Ditolak => 'danger',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $hasil = [];
        foreach (self::cases() as $case) {
            $hasil[$case->value] = $case->label();
        }

        return $hasil;
    }
}
