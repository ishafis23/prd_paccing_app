<?php

namespace App\Filament\Resources;

use App\Enums\MitraStatus;
use App\Enums\RoleName;
use App\Filament\Resources\MitraResource\Pages;
use App\Models\MitraProfile;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Tables;
use Filament\Tables\Table;

/** Pendaftar & mitra teknisi (dev-plan/mitra/00 Fase 1) — seleksi & status kemitraan. */
class MitraResource extends BaseResource
{
    protected static ?string $model = MitraProfile::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-plus';

    protected static ?string $navigationGroup = 'Kemitraan';

    protected static ?string $navigationLabel = 'Mitra Teknisi';

    protected static ?string $modelLabel = 'Mitra';

    protected static ?string $pluralModelLabel = 'Mitra Teknisi';

    protected static ?string $slug = 'mitra';

    /** @return array<int, string> */
    public static function rolePengelola(): array
    {
        return [RoleName::Owner->value, RoleName::Admin->value, RoleName::Hr->value];
    }

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(self::rolePengelola());
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return (bool) auth()->user()?->hasRole(RoleName::Owner->value);
    }

    public static function getNavigationBadge(): ?string
    {
        $baru = MitraProfile::where('status', MitraStatus::Pendaftaran->value)->count();

        return $baru > 0 ? (string) $baru : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pendaftaran baru yang belum diproses';
    }

    public static function berkasUrl(MitraProfile $m, string $jenis, int $index = 0): string
    {
        return route('mitra.berkas', ['mitra' => $m->id, 'jenis' => $jenis, 'index' => $index]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Daftar')->dateTime('d M Y H:i')->sortable(),
                Tables\Columns\TextColumn::make('kode')->label('Kode')->searchable()->copyable()->fontFamily('mono'),
                Tables\Columns\TextColumn::make('nama')->label('Nama')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('no_wa')->label('WhatsApp')->searchable()
                    ->url(fn (MitraProfile $r) => $r->waLink(), true)->color('success'),
                Tables\Columns\TextColumn::make('pengalaman_tahun')->label('Pengalaman')->suffix(' th')->sortable(),
                Tables\Columns\TextColumn::make('keahlian')->label('Keahlian')
                    ->formatStateUsing(fn ($state, MitraProfile $r) => MitraProfile::labelDaftar($r->keahlian, MitraProfile::KEAHLIAN))
                    ->limit(40)->wrap(),
                Tables\Columns\TextColumn::make('jenis_ac')->label('Jenis AC')->placeholder('-')
                    ->formatStateUsing(fn ($state, MitraProfile $r) => MitraProfile::labelDaftar($r->jenis_ac, MitraProfile::JENIS_AC)),
                Tables\Columns\TextColumn::make('area_layanan')->label('Area')
                    ->formatStateUsing(fn ($state, MitraProfile $r) => MitraProfile::labelDaftar($r->area_layanan, MitraProfile::AREA)),
                Tables\Columns\TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (MitraStatus $state) => $state->label())
                    ->color(fn (MitraStatus $state) => $state->color()),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('keahlian')->label('Keahlian')->options(MitraProfile::KEAHLIAN)
                    ->query(fn ($query, array $data) => $data['value'] ? $query->whereJsonContains('keahlian', $data['value']) : $query),
                Tables\Filters\SelectFilter::make('jenis_ac')->label('Jenis AC')->options(MitraProfile::JENIS_AC)
                    ->query(fn ($query, array $data) => $data['value'] ? $query->whereJsonContains('jenis_ac', $data['value']) : $query),
                Tables\Filters\SelectFilter::make('area')->label('Area')->options(MitraProfile::AREA)
                    ->query(fn ($query, array $data) => $data['value'] ? $query->whereJsonContains('area_layanan', $data['value']) : $query),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Periksa'),
            ])
            ->bulkActions([]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Status')
                ->columns(3)
                ->schema([
                    Infolists\Components\TextEntry::make('kode')->label('Kode')->fontFamily('mono')->copyable(),
                    Infolists\Components\TextEntry::make('status')->label('Status')->badge()
                        ->formatStateUsing(fn (MitraStatus $state) => $state->label())
                        ->color(fn (MitraStatus $state) => $state->color()),
                    Infolists\Components\TextEntry::make('created_at')->label('Mendaftar')->dateTime('d M Y H:i'),
                    Infolists\Components\TextEntry::make('status_alasan')->label('Catatan status terakhir')->placeholder('-')->columnSpanFull(),
                ]),

            Infolists\Components\Section::make('Data diri')
                ->columns(2)
                ->schema([
                    Infolists\Components\TextEntry::make('nama')->label('Nama'),
                    Infolists\Components\TextEntry::make('nik')->label('NIK')->copyable(),
                    Infolists\Components\TextEntry::make('no_wa')->label('WhatsApp')
                        ->url(fn (MitraProfile $r) => $r->waLink(), true)->color('success'),
                    Infolists\Components\TextEntry::make('email')->label('Email')->placeholder('-'),
                    Infolists\Components\TextEntry::make('alamat')->label('Alamat')->columnSpanFull(),
                    Infolists\Components\TextEntry::make('area_layanan')->label('Area layanan')
                        ->formatStateUsing(fn ($state, MitraProfile $r) => MitraProfile::labelDaftar($r->area_layanan, MitraProfile::AREA)),
                ]),

            Infolists\Components\Section::make('Pengalaman, kendaraan & alat')
                ->columns(2)
                ->schema([
                    Infolists\Components\TextEntry::make('pengalaman_tahun')->label('Lama pengalaman')->suffix(' tahun'),
                    Infolists\Components\TextEntry::make('keahlian')->label('Keahlian')
                        ->formatStateUsing(fn ($state, MitraProfile $r) => MitraProfile::labelDaftar($r->keahlian, MitraProfile::KEAHLIAN)),
                    Infolists\Components\TextEntry::make('jenis_ac')->label('Jenis AC dikuasai')->placeholder('-')
                        ->formatStateUsing(fn ($state, MitraProfile $r) => MitraProfile::labelDaftar($r->jenis_ac, MitraProfile::JENIS_AC)),
                    Infolists\Components\TextEntry::make('pengalaman_catatan')->label('Cerita pengalaman')->placeholder('-')->columnSpanFull(),
                    Infolists\Components\TextEntry::make('kendaraan_jenis')->label('Kendaraan')
                        ->formatStateUsing(fn (MitraProfile $r) => (MitraProfile::KENDARAAN[$r->kendaraan_jenis] ?? $r->kendaraan_jenis).' · '.$r->kendaraan_plat),
                    Infolists\Components\TextEntry::make('alat')->label('Alat dimiliki')->placeholder('-')
                        ->formatStateUsing(fn ($state, MitraProfile $r) => collect([MitraProfile::labelDaftar($r->alat, MitraProfile::ALAT), $r->alat_lainnya])->filter()->implode(', ')),
                ]),

            Infolists\Components\Section::make('Berkas foto')
                ->description('Data pribadi — jangan dibagikan di luar proses seleksi.')
                ->columns(3)
                ->schema([
                    Infolists\Components\ImageEntry::make('foto_ktp')->label('KTP')->height(180)
                        ->getStateUsing(fn (MitraProfile $r) => self::berkasUrl($r, 'ktp'))
                        ->url(fn (MitraProfile $r) => self::berkasUrl($r, 'ktp'), true),
                    Infolists\Components\ImageEntry::make('foto_selfie')->label('Selfie + KTP')->height(180)
                        ->getStateUsing(fn (MitraProfile $r) => self::berkasUrl($r, 'selfie'))
                        ->url(fn (MitraProfile $r) => self::berkasUrl($r, 'selfie'), true),
                    Infolists\Components\ImageEntry::make('foto_stnk')->label('STNK')->height(180)->placeholder('Tidak diunggah')
                        ->getStateUsing(fn (MitraProfile $r) => $r->foto_stnk ? self::berkasUrl($r, 'stnk') : null)
                        ->url(fn (MitraProfile $r) => $r->foto_stnk ? self::berkasUrl($r, 'stnk') : null, true),
                    Infolists\Components\ImageEntry::make('foto_alat')->label('Foto alat')->height(140)->placeholder('Tidak diunggah')
                        ->getStateUsing(fn (MitraProfile $r) => collect($r->foto_alat ?? [])->keys()->map(fn ($i) => self::berkasUrl($r, 'alat', $i))->all())
                        ->columnSpanFull(),
                ]),

            Infolists\Components\Section::make('Rekening')
                ->columns(3)
                ->collapsed()
                ->schema([
                    Infolists\Components\TextEntry::make('bank_nama')->label('Bank')->placeholder('-'),
                    Infolists\Components\TextEntry::make('bank_no_rekening')->label('No. rekening')->placeholder('-')->copyable(),
                    Infolists\Components\TextEntry::make('bank_atas_nama')->label('Atas nama')->placeholder('-'),
                ]),

            Infolists\Components\Section::make('Riwayat status')
                ->schema([
                    Infolists\Components\RepeatableEntry::make('statusLogs')->label('')
                        ->columns(4)
                        ->schema([
                            Infolists\Components\TextEntry::make('created_at')->label('Waktu')->dateTime('d M Y H:i'),
                            Infolists\Components\TextEntry::make('ke')->label('Menjadi')->badge()
                                ->formatStateUsing(fn (MitraStatus $state) => $state->label())
                                ->color(fn (MitraStatus $state) => $state->color()),
                            Infolists\Components\TextEntry::make('oleh.name')->label('Oleh')->placeholder('Pendaftar'),
                            Infolists\Components\TextEntry::make('alasan')->label('Alasan')->placeholder('-'),
                        ]),
                ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMitras::route('/'),
            'view' => Pages\ViewMitra::route('/{record}'),
        ];
    }
}
