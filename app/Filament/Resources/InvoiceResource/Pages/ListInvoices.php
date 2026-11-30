<?php

namespace App\Filament\Resources\InvoiceResource\Pages;

use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\InvoiceResource;
use App\Models\Customer;
use App\Models\Order;
use App\Services\InvoiceService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Auth\Access\AuthorizationException;

class ListInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    public function mount(): void
    {
        parent::mount();

        // Status invoice mengikuti pembayaran: dihitung ulang tiap daftar dibuka.
        app(InvoiceService::class)->segarkanSemuaAktif();
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('buatMultiOrder')
                ->label('Buat Invoice (Multi-Order)')
                ->icon('heroicon-o-document-plus')
                ->modalHeading('Buat Invoice dari beberapa order')
                ->modalDescription('Pilih customer (bisa tambah customer/cabang lain) lalu centang order selesai — semuanya masuk ke SATU invoice.')
                ->form([
                    Forms\Components\Select::make('customer_id')
                        ->label('Customer (ditagih di invoice)')
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search): array => self::cariCustomer($search))
                        ->getOptionLabelUsing(fn ($value): ?string => Customer::query()->find($value)?->nama)
                        ->live()
                        ->afterStateUpdated(fn (Forms\Set $set) => $set('order_ids', []))
                        ->required(),
                    Forms\Components\Select::make('customer_tambahan')
                        ->label('+ Tambah Customer (cabang lain)')
                        ->helperText('Opsional. Mis. cabang CK lain — order selesai mereka ikut bisa dicentang di invoice ini.')
                        ->multiple()
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search, Forms\Get $get): array => collect(self::cariCustomer($search))
                            ->except([(int) $get('customer_id')])->all())
                        ->getOptionLabelsUsing(fn (array $values): array => Customer::query()->whereIn('id', $values)->pluck('nama', 'id')->all())
                        ->live()
                        ->visible(fn (Forms\Get $get): bool => filled($get('customer_id'))),
                    Forms\Components\CheckboxList::make('order_ids')
                        ->label('Order selesai (belum punya invoice aktif)')
                        ->options(function (Forms\Get $get): array {
                            $ids = self::customerTerpilih($get);
                            if ($ids === []) {
                                return [];
                            }

                            return app(InvoiceService::class)->orderTersedia($ids)
                                ->sortBy(fn (Order $o): string => sprintf('%05d|%s|%010d', array_search($o->customer_id, $ids, true), $o->tanggal_jadwal?->format('Ymd'), $o->id))
                                ->mapWithKeys(fn (Order $o): array => [$o->id => self::labelOrder($o, count($ids) > 1)])->all();
                        })
                        ->bulkToggleable()
                        ->required()
                        ->columns(1),
                    Forms\Components\DatePicker::make('tanggal')->default(now())->required(),
                    Forms\Components\DatePicker::make('jatuh_tempo')->label('Jatuh tempo')->default(now()->addDays(7))->required(),
                    Forms\Components\Textarea::make('catatan')->label('Catatan (opsional)'),
                ])
                ->action(function (array $data) {
                    try {
                        $customerIds = collect([$data['customer_id'] ?? null])
                            ->merge((array) ($data['customer_tambahan'] ?? []))
                            ->filter()->map(fn ($id): int => (int) $id)->unique()->all();
                        $orders = Order::query()->whereIn('id', $data['order_ids'])->whereIn('customer_id', $customerIds)->get();
                        $invoice = app(InvoiceService::class)->buat($orders, auth()->user(), $data);
                    } catch (BusinessRuleException|AuthorizationException $e) {
                        Notification::make()->danger()->title('Gagal membuat invoice')->body($e->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title('Invoice '.$invoice->nomor.' dibuat (draft)')->send();
                    $this->redirect(InvoiceResource::getUrl('view', ['record' => $invoice]));
                }),
        ];
    }

    /** @return array<int, string> */
    private static function cariCustomer(string $search): array
    {
        return Customer::query()
            ->where('nama', 'like', '%'.$search.'%')->orderBy('nama')->limit(30)->pluck('nama', 'id')->all();
    }

    /**
     * Customer utama + tambahan (urutan dipertahankan, tanpa duplikat).
     *
     * @return array<int, int>
     */
    private static function customerTerpilih(Forms\Get $get): array
    {
        return collect([$get('customer_id')])
            ->merge((array) ($get('customer_tambahan') ?? []))
            ->filter(fn ($id): bool => filled($id))
            ->map(fn ($id): int => (int) $id)
            ->unique()->values()->all();
    }

    private static function labelOrder(Order $o, bool $denganCustomer = false): string
    {
        return collect([
            $denganCustomer ? '['.$o->customer?->nama.']' : null,
            '#'.$o->id,
            $o->tanggal_jadwal?->format('d M Y'),
            $o->customerAddress?->nama_lokasi,
            $o->ringkasanLayanan(),
            InvoiceResource::rp($o->total()),
        ])->filter()->implode(' · ');
    }
}
