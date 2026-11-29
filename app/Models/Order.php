<?php

namespace App\Models;

use App\Enums\CustomerJenis;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'customer_address_id',
        'service_catalog_id',
        'customer_ac_unit_id',
        'team_id',
        'teknisi_id',
        'jumlah_unit',
        'alamat_pengerjaan',
        'jenis_pelanggan',
        'tanggal_jadwal',
        'jam_jadwal',
        'titik_id',
        'interval_servis_bulan',
        'status',
        'metode_dipilih',
        'bayar_dilaporkan_teknisi',
        'bayar_dilaporkan_pada',
        'bayar_dilaporkan_oleh',
        'bukti_pembayaran',
        'laporan_terkirim_pada',
        'laporan_terkirim_oleh',
        'metode_dipilih_pada',
        'resi_token',
        'surat_jalan_token',
        'ditutup_pada',
        'catatan_admin',
        'keluhan',
        'alasan_kendala',
        'jenis_kendala',
        'kendala_pertama_pada',
        'kendala_pihak',
        'dibatalkan_pada',
        'dibatalkan_oleh',
        'perbaikan_menunggu_konfirmasi',
        'perbaikan_catatan',
        'perbaikan_estimasi_harga',
        'perbaikan_dilaporkan_oleh',
        'perbaikan_dilaporkan_pada',
        'is_klaim',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'jenis_pelanggan' => CustomerJenis::class,
            'metode_dipilih' => PaymentMethod::class,
            'jumlah_unit' => 'integer',
            'tanggal_jadwal' => 'date:Y-m-d',
            'bayar_dilaporkan_teknisi' => 'boolean',
            'bayar_dilaporkan_pada' => 'datetime',
            'ditutup_pada' => 'datetime',
            'laporan_terkirim_pada' => 'datetime',
            'metode_dipilih_pada' => 'datetime',
            'perbaikan_menunggu_konfirmasi' => 'boolean',
            'perbaikan_estimasi_harga' => 'decimal:2',
            'perbaikan_dilaporkan_pada' => 'datetime',
            'is_klaim' => 'boolean',
            'kendala_pertama_pada' => 'datetime',
            'dibatalkan_pada' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Alamat customer yg dikerjakan order ini (dev-plan/14) — nullable utk
     * order lama / customer tanpa data alamat. `alamat_pengerjaan` tetap
     * snapshot teks (surat jalan/teknisi tidak berubah).
     */
    public function customerAddress(): BelongsTo
    {
        return $this->belongsTo(CustomerAddress::class);
    }

    public function serviceCatalog(): BelongsTo
    {
        return $this->belongsTo(ServiceCatalog::class);
    }

    /**
     * Unit AC utk baris order_item pertama (dev-plan/12 §3.10 lanjutan) —
     * sama pola dgn service_catalog_id/jumlah_unit. Nullable/opsional;
     * customer tanpa data Unit AC terdaftar tetap bisa order spt biasa.
     */
    public function acUnit(): BelongsTo
    {
        return $this->belongsTo(CustomerAcUnit::class, 'customer_ac_unit_id');
    }

    /**
     * Tim baku yg dipakai saat assign (dev-plan/12 §3.13) — jejak
     * traceability saja, bukan sumber kebenaran anggota (lihat
     * `orderTechnicians()`/`timTeknisi()`).
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Slot jam kunjungan baku (dev-plan/18) — sumber `jam_jadwal` order ini.
     */
    public function titik(): BelongsTo
    {
        return $this->belongsTo(Titik::class);
    }

    public function teknisi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teknisi_id');
    }

    /**
     * Baris keanggotaan tim (B21) — berisi seluruh teknisi termasuk PIC.
     */
    public function orderTechnicians(): HasMany
    {
        return $this->hasMany(OrderTechnician::class);
    }

    /**
     * Seluruh teknisi dalam tim pengerjaan order (termasuk PIC).
     */
    public function timTeknisi(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'order_technicians', 'order_id', 'teknisi_id')
            ->withTimestamps();
    }

    /**
     * Apakah user merupakan anggota tim pengerjaan (PIC atau tercatat di
     * order_technicians). Legacy order tanpa baris tim tetap dikenali via PIC.
     */
    public function diassignkanKe(User $user): bool
    {
        if ((int) $this->teknisi_id === (int) $user->id) {
            return true;
        }

        return $this->orderTechnicians()
            ->where('teknisi_id', $user->id)
            ->exists();
    }

    /**
     * Order yang ditugaskan ke seorang teknisi (PIC atau anggota tim).
     */
    public function scopeUntukTeknisi(Builder $query, int $teknisiId): Builder
    {
        return $query->where(function (Builder $q) use ($teknisiId): void {
            $q->where('teknisi_id', $teknisiId)
                ->orWhereHas('orderTechnicians', fn (Builder $t) => $t->where('teknisi_id', $teknisiId));
        });
    }

    /**
     * Tanggal kerja order = tanggal yang dijadwalkan admin. Tidak ikut
     * bergeser ketika order baru diverifikasi/dibayar di hari lain
     * (updated_at berubah). Fallback updated_at hanya untuk data lama tanpa jadwal.
     */
    public function tanggalKerja(): CarbonInterface
    {
        return $this->tanggal_jadwal ?? $this->updated_at;
    }

    /** Saring order menurut tanggal kerja (lihat tanggalKerja()) dalam rentang tanggal, inklusif. */
    public function scopeTanggalKerjaAntara(Builder $query, string $dari, string $sampai): Builder
    {
        return $query->where(function (Builder $q) use ($dari, $sampai): void {
            $q->where(fn (Builder $j) => $j->whereDate('tanggal_jadwal', '>=', $dari)->whereDate('tanggal_jadwal', '<=', $sampai))
                ->orWhere(fn (Builder $n) => $n->whereNull('tanggal_jadwal')
                    ->whereDate('updated_at', '>=', $dari)->whereDate('updated_at', '<=', $sampai));
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Teknisi yang lapor "Ada Perbaikan" (dev-plan/13 §2) — hanya terisi
     * selagi perbaikan_menunggu_konfirmasi true.
     */
    public function pelaporPerbaikan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'perbaikan_dilaporkan_oleh');
    }

    public function workReports(): HasMany
    {
        return $this->hasMany(WorkReport::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function serviceReminder(): HasOne
    {
        return $this->hasOne(ServiceReminder::class)->latestOfMany();
    }

    public function incomes(): HasMany
    {
        return $this->hasMany(Income::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function teknisiExpenses(): HasMany
    {
        return $this->hasMany(TeknisiExpense::class);
    }

    public function totalCorrections(): HasMany
    {
        return $this->hasMany(OrderTotalCorrection::class);
    }

    /**
     * Baris layanan order (dev-plan/13) — baris pertama dibuat otomatis
     * saat order dibuat (lihat booted()), baris tambahan (mis. sparepart
     * hasil "Ada Perbaikan") lewat OrderService::tambahLayanan().
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Total tagihan = jumlah seluruh order_items. Fallback ke
     * harga-katalog-lama kalau entah kenapa order belum punya order_items
     * sama sekali (mestinya tidak terjadi berkat booted(), tapi dijaga
     * agar data lama sebelum migrasi backfill tetap tampil benar).
     */
    public function total(): float
    {
        $items = $this->orderItems;

        if ($items->isNotEmpty()) {
            return (float) $items
                ->reject(fn (OrderItem $i) => $i->dibatalkan())
                ->sum(fn (OrderItem $i) => (float) $i->harga * $i->jumlah);
        }

        $price = $this->serviceCatalog?->harga ?? 0;

        return (float) $price * (int) $this->jumlah_unit;
    }

    /**
     * Baris item yang dihitung sebagai layanan/unit: bukan dibatalkan dan
     * bukan baris penyesuaian koreksi total.
     *
     * @return Collection<int, OrderItem>
     */
    private function itemsUnitAktif(): Collection
    {
        return $this->orderItems->reject(fn (OrderItem $i) => $i->dibatalkan() || $i->penyesuaian);
    }

    /**
     * Jumlah unit sebenarnya = Σ order_items.jumlah baris aktif. Kolom
     * `jumlah_unit` hanya fallback utk order tanpa item.
     */
    public function jumlahUnit(): int
    {
        if ($this->orderItems->isEmpty()) {
            return (int) $this->jumlah_unit ?: 1;
        }

        return (int) $this->itemsUnitAktif()->sum('jumlah');
    }

    /**
     * Ringkasan per layanan, mis. "Cuci AC · 2 unit, Ganti Kapasitor · 1 unit".
     */
    public function ringkasanLayanan(): string
    {
        $aktif = $this->itemsUnitAktif();

        if ($aktif->isEmpty()) {
            $nama = $this->serviceCatalog !== null
                ? str($this->serviceCatalog->jenis_layanan->value)->headline()->toString()
                : 'Layanan';

            return $nama.' · '.$this->jumlahUnit().' unit';
        }

        return $aktif
            ->groupBy(fn (OrderItem $i) => str_contains((string) $i->nama_layanan, '_')
                ? str($i->nama_layanan)->headline()->toString() // data lama menyimpan nilai enum mentah (cuci_ac)
                : ($i->nama_layanan ?: 'Layanan'))
            ->map(fn ($baris, string $nama) => $nama.' · '.(int) $baris->sum('jumlah').' unit')
            ->implode(', ');
    }

    /**
     * Omset JASA order. Bila admin sudah mencatat pembayaran dengan split omset
     * (dev-plan/24), angka itulah yang dipakai; tanpa pembayaran fallback ke
     * rincian order_items. Material tidak pernah ikut dihitung.
     */
    public function omsetJasa(): float
    {
        $split = $this->latestPayment?->splitOmset();

        return $split !== null ? $split['jasa'] : $this->totalPerKomponen()['jasa'];
    }

    /**
     * Omset order dipisah per komponen baris: ['jasa' => x, 'material' => y].
     *
     * @return array{jasa: float, material: float}
     */
    public function totalPerKomponen(): array
    {
        return OrderItem::totalPerKomponen($this->orderItems);
    }

    /**
     * Baris order_items pertama dibuat otomatis dari service_catalog_id/
     * jumlah_unit saat order dibuat — supaya Order::total() konsisten
     * lintas semua jalur pembuatan order (OrderService, factory, seeder)
     * tanpa perlu tiap caller ingat bikin order_items manual.
     */
    protected static function booted(): void
    {
        static::created(function (Order $order): void {
            if ($order->orderItems()->exists()) {
                return;
            }

            $catalog = $order->serviceCatalog;

            $order->orderItems()->create([
                'service_catalog_id' => $catalog?->id,
                'customer_ac_unit_id' => $order->customer_ac_unit_id,
                'nama_layanan' => $catalog !== null ? str($catalog->jenis_layanan->value)->headline()->toString() : 'Layanan',
                'kategori' => $catalog?->jenis_layanan,
                'harga' => $catalog?->harga ?? 0,
                'jumlah' => $order->jumlah_unit ?? 1,
            ]);
        });
    }

    /**
     * Pastikan order punya token resi publik (B14a). Dibuat saat order
     * berstatus `selesai`; aman dipanggil berulang (idempotent).
     */
    public function pastikanResiToken(): string
    {
        if ($this->resi_token === null) {
            $this->resi_token = Str::random(40);
            $this->save();
        }

        return $this->resi_token;
    }

    /**
     * Pastikan order punya token Surat Jalan publik (dev-plan/12 §3.12) —
     * dibuat sekali (idempotent), dipakai admin sebelum tim berangkat.
     */
    public function pastikanSuratJalanToken(): string
    {
        if ($this->surat_jalan_token === null) {
            $this->surat_jalan_token = Str::random(40);
            $this->save();
        }

        return $this->surat_jalan_token;
    }

    public function review(): HasOne
    {
        return $this->hasOne(OrderReview::class);
    }

    public function videos(): HasMany
    {
        return $this->hasMany(OrderVideo::class)->orderByDesc('id');
    }

    public function kendalaBuktis(): HasMany
    {
        return $this->hasMany(OrderKendalaBukti::class)->orderByDesc('id');
    }

    public function cashHandovers(): HasMany
    {
        return $this->hasMany(CashHandover::class);
    }

    /** Laporan pengerjaan sudah dikirim ke customer (WA otomatis / ditandai admin). */
    public function laporanTerkirim(): bool
    {
        return $this->laporan_terkirim_pada !== null;
    }

    /** Teknisi menandai pembayaran order ini sebagai tunai. */
    public function metodeTunai(): bool
    {
        return $this->metode_dipilih === PaymentMethod::Cash;
    }

    /**
     * Order sudah ditutup teknisi lewat slider "Selesaikan Order" (B32):
     * metode pembayaran terkunci & tidak bisa diubah lagi.
     */
    public function sudahDitutup(): bool
    {
        return $this->ditutup_pada !== null;
    }

    public function photos(): HasMany
    {
        return $this->hasMany(OrderPhoto::class);
    }
}
