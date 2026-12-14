<?php

namespace App\Filament\Pages;

use App\Enums\RoleName;
use App\Models\WebAccessSetting;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/** Owner (superadmin) membuka/menutup akses web, mis. agar teknisi fokus memakai APK. */
class KontrolAksesWeb extends Page
{
    protected static string $view = 'filament.pages.kontrol-akses-web';

    protected static ?string $navigationGroup = 'Manajemen';

    protected static ?string $navigationLabel = 'Akses Web';

    protected static ?string $title = 'Akses Web';

    protected static ?string $navigationIcon = 'heroicon-o-lock-closed';

    protected static ?string $slug = 'akses-web';

    public bool $teknisiBuka = true;

    public bool $portalBuka = true;

    public bool $publikBuka = true;

    public string $pesan = '';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasRole(RoleName::Owner->value);
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $setting = WebAccessSetting::aktif();

        $this->teknisiBuka = $setting->teknisi_buka;
        $this->portalBuka = $setting->portal_buka;
        $this->publikBuka = $setting->publik_buka;
        $this->pesan = (string) $setting->pesan;
    }

    public function simpan(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->validate(['pesan' => ['nullable', 'string', 'max:500']]);

        WebAccessSetting::aktif()->fill([
            'teknisi_buka' => $this->teknisiBuka,
            'portal_buka' => $this->portalBuka,
            'publik_buka' => $this->publikBuka,
            'pesan' => trim($this->pesan) ?: null,
        ])->save();

        Notification::make()->title('Akses web disimpan')->body('Berlaku langsung.')->success()->send();
    }
}
