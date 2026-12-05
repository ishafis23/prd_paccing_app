<?php

namespace App\Filament\Resources\InfoAplikasiResource\Pages;

use App\Filament\Resources\InfoAplikasiResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfoAplikasis extends ListRecords
{
    protected static string $resource = InfoAplikasiResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Buat Info')];
    }
}
