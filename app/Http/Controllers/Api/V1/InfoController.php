<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\InfoAplikasi;
use App\Models\PaymentChannel;
use App\Services\BusinessInfoService;
use Illuminate\Http\JsonResponse;

/** Info pembayaran (QRIS/rekening) & kontak usaha untuk layar "Pembayaran" aplikasi teknisi. */
class InfoController extends Controller
{
    public function pembayaran(BusinessInfoService $usaha): JsonResponse
    {
        $channels = PaymentChannel::query()->aktif()->terurut()->get()->map(fn (PaymentChannel $c): array => [
            'id' => $c->id,
            'jenis' => $c->jenis->value,
            'nama' => $c->nama,
            'atas_nama' => $c->atas_nama,
            'nama_bank' => $c->nama_bank,
            'nomor_rekening' => $c->nomor_rekening,
            'gambar_url' => $c->gambar ? asset('storage/'.ltrim($c->gambar, '/')) : null,
            'diperbarui' => $c->updated_at?->toIso8601String(),
        ])->values();

        $info = $usaha->data();

        return response()->json(['data' => [
            'channel' => $channels,
            'usaha' => [
                'nama' => $usaha->namaUsaha(),
                'logo_url' => $usaha->logoUrl(),
                'alamat' => $usaha->alamatTampil(),
                'kontak_wa' => $usaha->kontakWaTampil(),
                'email' => $info->email,
                'bank_nama' => $info->bank_nama,
                'bank_rekening' => $info->bank_rekening,
                'bank_atas_nama' => $info->bank_atas_nama,
            ],
        ]]);
    }

    /** Daftar info/pengumuman yang tayang (aktif & belum kedaluwarsa). */
    public function daftar(): JsonResponse
    {
        $data = InfoAplikasi::query()->tayang()->terurut()->get()->map(fn (InfoAplikasi $i): array => [
            'id' => $i->id,
            'judul' => $i->judul,
            'isi' => $i->isi,
            'kategori' => $i->kategori->value,
            'gambar_url' => $i->gambar ? asset('storage/'.ltrim($i->gambar, '/')) : null,
            'berlaku_sampai' => $i->berlaku_sampai?->toDateString(),
            'diperbarui' => $i->updated_at?->toIso8601String(),
        ])->values();

        return response()->json(['data' => $data]);
    }
}
