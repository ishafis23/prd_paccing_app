<?php

namespace App\Filament\Resources\InfoAplikasiResource\Pages;

use App\Filament\Resources\InfoAplikasiResource;
use Filament\Resources\Pages\EditRecord;

class EditInfoAplikasi extends EditRecord
{
    protected static string $resource = InfoAplikasiResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['dicatat_oleh'] = auth()->id();

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
