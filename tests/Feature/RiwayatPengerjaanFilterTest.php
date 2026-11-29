<?php

use App\Enums\OrderStatus;
use App\Enums\RoleName;
use App\Enums\ServiceType;
use App\Livewire\Teknisi\RiwayatPengerjaan;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ServiceCatalog;
use App\Models\User;
use App\Services\TeknisiKeuanganService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->teknisi = User::factory()->create();
    $this->teknisi->assignRole(RoleName::Teknisi->value);
});

it('filter cariNama hanya menampilkan order dgn nama customer yang cocok', function () {
    $andi = Customer::factory()->create(['nama' => 'Andi Wijaya']);
    $siti = Customer::factory()->create(['nama' => 'Siti Aminah']);

    Order::factory()->create(['teknisi_id' => $this->teknisi->id, 'customer_id' => $andi->id, 'status' => OrderStatus::Selesai]);
    Order::factory()->create(['teknisi_id' => $this->teknisi->id, 'customer_id' => $siti->id, 'status' => OrderStatus::Selesai]);

    Livewire::actingAs($this->teknisi)
        ->test(RiwayatPengerjaan::class)
        ->set('cariNama', 'Andi')
        ->assertSee('Andi Wijaya')
        ->assertDontSee('Siti Aminah');
});

it('tanggal riwayat = tanggal jadwal admin, walau diverifikasi di hari lain (dev-plan/1)', function () {
    $customerA = Customer::factory()->create(['nama' => 'Stella Jadwal 28']);
    $customerB = Customer::factory()->create(['nama' => 'Order Jadwal 29']);

    // Dijadwalkan 28 Nov, baru diverifikasi admin 29 Nov (updated_at bergeser).
    $orderA = Order::factory()->create(['teknisi_id' => $this->teknisi->id, 'customer_id' => $customerA->id,
        'status' => OrderStatus::Selesai, 'tanggal_jadwal' => '2026-11-28']);
    $orderA->updated_at = Carbon::parse('2026-11-29 10:00:00');
    $orderA->saveQuietly();

    Order::factory()->create(['teknisi_id' => $this->teknisi->id, 'customer_id' => $customerB->id,
        'status' => OrderStatus::Selesai, 'tanggal_jadwal' => '2026-11-29']);

    Livewire::actingAs($this->teknisi)
        ->test(RiwayatPengerjaan::class)
        ->assertSeeInOrder(['Order Jadwal 29', 'Stella Jadwal 28', '28 Nov 2026'])
        ->set('tanggal', '2026-11-28')
        ->assertSee('Stella Jadwal 28')
        ->assertDontSee('Order Jadwal 29')
        ->set('tanggal', '2026-11-29')
        ->assertSee('Order Jadwal 29')
        ->assertDontSee('Stella Jadwal 28');
});

it('capaian kerja harian dihitung pada tanggal jadwal, bukan tanggal verifikasi', function () {
    $order = Order::factory()->create(['teknisi_id' => $this->teknisi->id,
        'status' => OrderStatus::Selesai, 'tanggal_jadwal' => '2026-11-28']);
    $order->updated_at = Carbon::parse('2026-11-29 10:00:00');
    $order->saveQuietly();

    $harian = app(TeknisiKeuanganService::class)->capaian($this->teknisi, '2026-11')['harian'];

    expect($harian[27]['selesai'])->toBe(1)
        ->and($harian[28]['selesai'])->toBe(0);
});

it('filter jenisLayanan hanya menampilkan order dgn kategori katalog yang cocok', function () {
    $customerCuci = Customer::factory()->create(['nama' => 'Customer Cuci']);
    $customerService = Customer::factory()->create(['nama' => 'Customer Service']);
    $catalogCuci = ServiceCatalog::factory()->create(['jenis_layanan' => ServiceType::CuciAc]);
    $catalogService = ServiceCatalog::factory()->create(['jenis_layanan' => ServiceType::ServiceAc]);

    Order::factory()->create([
        'teknisi_id' => $this->teknisi->id, 'customer_id' => $customerCuci->id,
        'service_catalog_id' => $catalogCuci->id, 'status' => OrderStatus::Selesai,
    ]);
    Order::factory()->create([
        'teknisi_id' => $this->teknisi->id, 'customer_id' => $customerService->id,
        'service_catalog_id' => $catalogService->id, 'status' => OrderStatus::Selesai,
    ]);

    Livewire::actingAs($this->teknisi)
        ->test(RiwayatPengerjaan::class)
        ->set('jenisLayanan', ServiceType::CuciAc->value)
        ->assertSee('Customer Cuci')
        ->assertDontSee('Customer Service');
});

it('resetFilter mengosongkan semua filter & tombolnya cuma tampil kalau ada filter aktif', function () {
    $customer = Customer::factory()->create(['nama' => 'Customer Reset']);
    Order::factory()->create(['teknisi_id' => $this->teknisi->id, 'customer_id' => $customer->id, 'status' => OrderStatus::Selesai]);

    Livewire::actingAs($this->teknisi)
        ->test(RiwayatPengerjaan::class)
        ->assertDontSee('Reset Filter')
        ->set('cariNama', 'tidak ada yg cocok')
        ->assertSee('Reset Filter')
        ->assertSee('Tidak ada yang cocok')
        ->call('resetFilter')
        ->assertSet('cariNama', '')
        ->assertDontSee('Reset Filter')
        ->assertSee('Customer Reset');
});

it('link order di riwayat memakai URL deterministik dari APP_URL (hosting subfolder)', function () {
    config(['app.url' => 'https://mycompany.web.id/paccing/public']);

    $order = Order::factory()->create([
        'teknisi_id' => $this->teknisi->id,
        'status' => OrderStatus::Selesai,
    ]);

    Livewire::actingAs($this->teknisi)
        ->test(RiwayatPengerjaan::class)
        ->assertSee('https://mycompany.web.id/paccing/public/teknisi/order/'.$order->id);
});
