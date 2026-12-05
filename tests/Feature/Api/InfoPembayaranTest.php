<?php

use App\Models\PaymentChannel;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->teknisi = tap(User::factory()->create(), fn ($u) => $u->assignRole('teknisi'));
});

it('menolak tanpa login', function () {
    $this->getJson('/api/v1/info/pembayaran')->assertUnauthorized();
});

it('mengembalikan hanya channel aktif beserta URL gambar QRIS dan info usaha', function () {
    PaymentChannel::create(['nama' => 'QRIS Utama', 'jenis' => 'qris', 'gambar' => 'payment-channels/q.png', 'aktif' => true]);
    PaymentChannel::create(['nama' => 'BCA', 'jenis' => 'bank', 'nama_bank' => 'BCA', 'nomor_rekening' => '123', 'atas_nama' => 'Paccing', 'aktif' => true]);
    PaymentChannel::create(['nama' => 'Lama', 'jenis' => 'bank', 'nama_bank' => 'BNI', 'nomor_rekening' => '9', 'aktif' => false]);

    Sanctum::actingAs($this->teknisi);

    $r = $this->getJson('/api/v1/info/pembayaran')->assertOk()
        ->assertJsonCount(2, 'data.channel')
        ->assertJsonStructure(['data' => ['channel', 'usaha' => ['nama', 'logo_url', 'kontak_wa', 'bank_rekening']]]);

    $qris = collect($r->json('data.channel'))->firstWhere('jenis', 'qris');
    expect($qris['gambar_url'])->toContain('storage/payment-channels/q.png');
});

it('GET /info hanya memuat info aktif yang belum kedaluwarsa, terurut', function () {
    $buat = fn (array $a) => \App\Models\InfoAplikasi::create($a + ['kategori' => 'pengumuman']);
    $buat(['judul' => 'B', 'urutan' => 2, 'aktif' => true]);
    $buat(['judul' => 'A', 'urutan' => 1, 'aktif' => true, 'gambar' => 'info-aplikasi/p.png']);
    $buat(['judul' => 'Nonaktif', 'aktif' => false]);
    $buat(['judul' => 'Kedaluwarsa', 'aktif' => true, 'berlaku_sampai' => now()->subDay()->toDateString()]);
    $buat(['judul' => 'Masih Berlaku', 'urutan' => 3, 'aktif' => true, 'berlaku_sampai' => now()->toDateString()]);

    Sanctum::actingAs($this->teknisi);

    $r = $this->getJson('/api/v1/info')->assertOk()->assertJsonCount(3, 'data');
    expect(collect($r->json('data'))->pluck('judul')->all())->toBe(['A', 'B', 'Masih Berlaku']);
    expect($r->json('data.0.gambar_url'))->toContain('storage/info-aplikasi/p.png');
});

it('GET /info menolak tanpa login', function () {
    $this->getJson('/api/v1/info')->assertUnauthorized();
});
