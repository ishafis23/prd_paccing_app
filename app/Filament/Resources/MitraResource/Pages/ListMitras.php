<?php

namespace App\Filament\Resources\MitraResource\Pages;

use App\Enums\MitraStatus;
use App\Filament\Resources\MitraResource;
use App\Models\MitraProfile;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListMitras extends ListRecords
{
    protected static string $resource = MitraResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('halamanPublik')
                ->label('Lihat halaman mitra')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(route('mitra.landing'), true),
        ];
    }

    public function getTabs(): array
    {
        $tab = fn (array $status, string $label) => Tab::make($label)
            ->badge(MitraProfile::whereIn('status', array_map(fn (MitraStatus $s) => $s->value, $status))->count() ?: null)
            ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', array_map(fn (MitraStatus $s) => $s->value, $status)));

        return [
            'baru' => $tab([MitraStatus::Pendaftaran], 'Pendaftaran Baru'),
            'proses' => $tab([MitraStatus::PerbaikanBerkas, MitraStatus::Seleksi, MitraStatus::Training, MitraStatus::UjiKerja], 'Dalam Proses'),
            'aktif' => $tab([MitraStatus::Aktif, MitraStatus::Pembinaan], 'Aktif'),
            'selesai' => $tab([MitraStatus::Ditolak, MitraStatus::Dinonaktifkan], 'Ditolak / Nonaktif'),
            'semua' => Tab::make('Semua'),
        ];
    }
}
