<?php

namespace App\Filament\Resources\MitraResource\Pages;

use App\Enums\MitraStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\MitraResource;
use App\Models\MitraProfile;
use App\Services\MitraPendaftaranService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewMitra extends ViewRecord
{
    protected static string $resource = MitraResource::class;

    protected function getHeaderActions(): array
    {
        /** @var MitraProfile $mitra */
        $mitra = $this->getRecord();

        return [
            Actions\Action::make('chatWa')
                ->label('Chat WhatsApp')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->color('success')
                ->url($mitra->waLink(), true),

            Actions\Action::make('ubahStatus')
                ->label('Ubah status')
                ->icon('heroicon-o-arrow-path')
                ->form([
                    Forms\Components\Select::make('status')
                        ->label('Status baru')
                        ->options(collect(MitraStatus::options())->except($mitra->status->value)->all())
                        ->required(),
                    Forms\Components\Textarea::make('alasan')
                        ->label('Alasan / langkah berikutnya')
                        ->helperText('Disimpan di riwayat. Sampaikan juga ke pendaftar lewat WhatsApp.')
                        ->required()
                        ->maxLength(1000),
                ])
                ->action(function (array $data) use ($mitra): void {
                    try {
                        app(MitraPendaftaranService::class)->ubahStatus($mitra, MitraStatus::from($data['status']), $data['alasan'], auth()->user());
                    } catch (BusinessRuleException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();

                        return;
                    }

                    Notification::make()->title('Status diubah menjadi '.$mitra->status->label())->success()->send();
                    $this->refreshFormData(['status', 'status_alasan']);
                }),

            Actions\DeleteAction::make(),
        ];
    }
}
