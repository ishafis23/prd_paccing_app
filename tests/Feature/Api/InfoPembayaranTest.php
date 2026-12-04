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
