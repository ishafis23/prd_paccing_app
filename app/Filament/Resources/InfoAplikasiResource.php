<?php

namespace App\Filament\Resources;

use App\Enums\InfoKategori;
use App\Filament\Resources\InfoAplikasiResource\Pages;
use App\Models\InfoAplikasi;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;

/** Menu Manajemen → Info Aplikasi: pengumuman/SOP/poster yang tampil di aplikasi teknisi. */
class InfoAplikasiResource extends BaseResource
{
    protected static ?string $model = InfoAplikasi::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationGroup = 'Manajemen';

    protected static ?string $navigationLabel = 'Info Aplikasi';

    protected static ?string $modelLabel = 'Info Aplikasi';

    protected static ?string $pluralModelLabel = 'Info Aplikasi';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('judul')->required()->maxLength(255)->columnSpanFull(),
            Forms\Components\Select::make('kategori')
                ->options(collect(InfoKategori::cases())->mapWithKeys(fn (InfoKategori $k) => [$k->value => $k->label()]))
                ->default(InfoKategori::Pengumuman->value)
                ->required(),
            Forms\Components\TextInput::make('urutan')->numeric()->default(0)->minValue(0)
                ->helperText('Angka kecil tampil lebih dulu.'),
            Forms\Components\Textarea::make('isi')->rows(6)->maxLength(5000)->columnSpanFull(),
            Forms\Components\FileUpload::make('gambar')
                ->label('Gambar (opsional)')
                ->image()
                ->disk('public')
                ->directory('info-aplikasi')
                ->maxSize(2048)
                ->rules([
                    fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                        if ($value instanceof \Illuminate\Http\UploadedFile) {
                            try {
                                app(\App\Services\StorageQuotaService::class)->pastikanCukup($value->getSize());
                            } catch (\App\Exceptions\BusinessRuleException $e) {
                                $fail($e->getMessage());
                            }
                        }
                    },
                ])
                ->helperText('PNG/JPG maks. 2MB, misalnya poster atau panduan bergambar.')
                ->columnSpanFull(),
            Forms\Components\DatePicker::make('berlaku_sampai')
                ->label('Berlaku sampai')
                ->helperText('Kosongkan bila tidak ada batas waktu.'),
            Forms\Components\Toggle::make('aktif')->label('Aktif')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->terurut())
            ->columns([
                Tables\Columns\TextColumn::make('judul')->searchable(),
                Tables\Columns\TextColumn::make('kategori')->badge()
                    ->formatStateUsing(fn (InfoKategori $state): string => $state->label()),
                Tables\Columns\ImageColumn::make('gambar')->disk('public')->size(40),
                Tables\Columns\TextColumn::make('urutan')->sortable(),
                Tables\Columns\TextColumn::make('berlaku_sampai')->date('d M Y')->placeholder('—'),
                Tables\Columns\IconColumn::make('aktif')->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfoAplikasis::route('/'),
            'create' => Pages\CreateInfoAplikasi::route('/create'),
            'edit' => Pages\EditInfoAplikasi::route('/{record}/edit'),
        ];
    }
}
