<?php

namespace App\Http\Middleware;

use App\Models\WebAccessSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menutup bagian web tertentu atas pilihan Owner (menu "Akses Web").
 * Pemakaian: ->middleware('web.akses:teknisi'). Tidak menyentuh /api (APK),
 * panel admin, maupun link bertoken yang dikirim ke customer.
 */
class CekAksesWeb
{
    public function handle(Request $request, Closure $next, string $bagian): Response
    {
        $setting = WebAccessSetting::aktif();

        if (! $setting->{$bagian.'_buka'}) {
            return response()->view('web-ditutup', ['bagian' => $bagian, 'pesan' => $setting->pesan], 503);
        }

        return $next($request);
    }
}
