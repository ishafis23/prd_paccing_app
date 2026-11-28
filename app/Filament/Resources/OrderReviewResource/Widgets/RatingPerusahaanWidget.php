<?php

namespace App\Filament\Resources\OrderReviewResource\Widgets;

use App\Services\UlasanService;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Rating perusahaan dari ulasan customer di resi (seluruh teknisi). */
class RatingPerusahaanWidget extends BaseWidget
{
    // Tidak lazy: angka ikut ter-render di respons halaman (bisa diuji lewat HTTP).
    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $svc = app(UlasanService::class);
        $semua = $svc->ringkasanPerusahaan();
        $bulanIni = $svc->ringkasanPerusahaan(now()->startOfMonth());

        $fmt = fn (?float $v): string => $v === null ? '—' : number_format($v, 1, ',', '.').' / 5';
        $warna = fn (?float $v): string => $v === null ? 'gray' : ($v >= 4 ? 'success' : ($v >= 3 ? 'warning' : 'danger'));

        $sebaran = collect($semua['sebaran'])
            ->map(fn (int $n, int $bintang): string => $bintang.'★ '.$n)
            ->implode(' · ');

        return [
            Stat::make('Rating Perusahaan', $fmt($semua['rata_rata']))
                ->description('Dari '.$semua['jumlah'].' ulasan customer (semua waktu)')
                ->descriptionIcon('heroicon-m-star')
                ->color($warna($semua['rata_rata'])),
            Stat::make('Rating Bulan Ini', $fmt($bulanIni['rata_rata']))
                ->description($bulanIni['jumlah'].' ulasan sejak '.now()->startOfMonth()->translatedFormat('j M Y'))
                ->color($warna($bulanIni['rata_rata'])),
            Stat::make('Customer Puas (4–5★)', $semua['puas_persen'] === null ? '—' : $semua['puas_persen'].'%')
                ->description($sebaran)
                ->color($semua['puas_persen'] === null ? 'gray' : ($semua['puas_persen'] >= 80 ? 'success' : 'warning')),
        ];
    }
}
