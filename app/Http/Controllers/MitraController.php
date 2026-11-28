<?php

namespace App\Http\Controllers;

use App\Enums\RoleName;
use App\Models\MitraProfile;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Halaman publik program mitra + berkas pendaftar (privat, hanya staf). */
class MitraController extends Controller
{
    public function landing(): View
    {
        return view('mitra.landing');
    }

    /** Foto berkas calon mitra dari disk privat. `$jenis`: ktp | selfie | stnk | alat (+ $index). */
    public function berkas(MitraProfile $mitra, string $jenis, int $index = 0): StreamedResponse
    {
        abort_unless(auth()->user()?->hasAnyRole([RoleName::Owner->value, RoleName::Admin->value, RoleName::Hr->value]), 403);

        $path = match ($jenis) {
            'ktp' => $mitra->foto_ktp,
            'selfie' => $mitra->foto_selfie,
            'stnk' => $mitra->foto_stnk,
            'alat' => $mitra->foto_alat[$index] ?? null,
            default => null,
        };

        $disk = Storage::disk(MitraProfile::DISK);
        abort_if($path === null || ! $disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, max-age=600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
