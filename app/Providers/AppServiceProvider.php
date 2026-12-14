<?php

namespace App\Providers;

use App\Http\Responses\LoginResponse;
use App\Http\Responses\LogoutResponse;
use Filament\Http\Responses\Auth\Contracts\LoginResponse as LoginResponseContract;
use Filament\Http\Responses\Auth\Contracts\LogoutResponse as LogoutResponseContract;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Livewire\Features\SupportFileUploads\GenerateSignedUploadUrl;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Akses web yang ditutup Owner juga berlaku untuk aksi dari halaman
        // yang sudah terlanjur terbuka (request /livewire/update).
        \Livewire\Livewire::addPersistentMiddleware([\App\Http\Middleware\CekAksesWeb::class]);

        // API mobile: batasi percobaan login per email+IP, dan aksi tulis berat per token.
        \Illuminate\Support\Facades\RateLimiter::for('api-login', fn (\Illuminate\Http\Request $r) => \Illuminate\Cache\RateLimiting\Limit::perMinute(5)
            ->by(mb_strtolower((string) $r->input('email')).'|'.$r->ip()));
        \Illuminate\Support\Facades\RateLimiter::for('api-tulis', fn (\Illuminate\Http\Request $r) => \Illuminate\Cache\RateLimiting\Limit::perMinute(120)
            ->by((string) ($r->user()?->id ?? $r->ip())));
        \Illuminate\Support\Facades\RateLimiter::for('api', fn (\Illuminate\Http\Request $r) => \Illuminate\Cache\RateLimiting\Limit::perMinute(240)
            ->by((string) ($r->user()?->id ?? $r->ip())));

        // Draft gaji = hasil hitung yang ikut berubah bila data sumbernya
        // (OFF, pulang cepat, absensi, insentif) berubah — tanpa harus klik
        // "Hitung Ulang" manual. Gaji ACC/dibayar tidak disentuh.
        foreach ([
            \App\Models\TechnicianOffDay::class,
            \App\Models\TechnicianEarlyLeave::class,
            \App\Models\DailyAttendance::class,
            \App\Models\TechnicianIncentive::class,
        ] as $model) {
            $segarkan = fn ($m) => app(\App\Services\PayrollService::class)
                ->segarkanDraft((int) $m->user_id, $m->tanggal);
            $model::saved($segarkan);
            $model::deleted($segarkan);
        }

        // Games 5 (omset jasa tim) & Games 6 (unit): dihitung otomatis per tanggal
        // order dijadwalkan, lalu masuk ledger insentif -> ikut gaji (draft
        // disegarkan oleh hook TechnicianIncentive di atas).
        $hitungGames = fn (?int $orderId) => $orderId === null ? null
            : (($order = \App\Models\Order::find($orderId)) ? app(\App\Services\TechnicianIncentiveService::class)->hitungGames56UntukOrder($order) : null);
        \App\Models\Order::saved(fn ($m) => $hitungGames($m->id));
        \App\Models\OrderItem::saved(fn ($m) => $hitungGames($m->order_id));
        \App\Models\OrderItem::deleted(fn ($m) => $hitungGames($m->order_id));
        \App\Models\Payment::saved(fn ($m) => $hitungGames($m->order_id));
        \App\Models\Payment::deleted(fn ($m) => $hitungGames($m->order_id));
        \App\Models\OrderTechnician::saved(fn ($m) => $hitungGames($m->order_id));
        \App\Models\OrderTechnician::deleted(fn ($m) => $hitungGames($m->order_id));

        // Kasbon (dev-plan/28): kasbon lama tetap ikut dipotong di periode
        // berikutnya, jadi segarkan semua draft yang berakhir setelah tanggalnya.
        $segarkanKasbon = fn ($m) => app(\App\Services\PayrollService::class)
            ->segarkanDraftSejak((int) $m->user_id, $m->tanggal);
        \App\Models\TechnicianAdvance::saved($segarkanKasbon);
        \App\Models\TechnicianAdvance::deleted($segarkanKasbon);

        // dev-plan/17 insiden 18 Sep: URL::forceRootUrl(config('app.url'))
        // sempat dipasang di sini utk perbaiki redirect login di hosting
        // subfolder (domain.com/paccing/public) — TAPI merusak SEMUA upload
        // foto Livewire (URL upload-file jadi dobel /paccing/public/paccing/
        // public/..., 404). Sebabnya: Livewire menandatangani URL upload
        // secara RELATIF lalu meng-absolut-kannya sendiri
        // (GenerateSignedUploadUrl::signedRoute() di
        // vendor/livewire/livewire) — begitu root dipaksa ke URL yang
        // punya path (/paccing/public), path itu ikut kehitung dobel.
        // Dicabut — root request Laravel yang asli (tanpa paksaan) sudah
        // benar utk struktur folder bertingkat biasa (bukan lewat reverse
        // proxy) seperti hosting ini. Kalau redirect login subfolder
        // ternyata masih salah tanpa ini, perbaikannya HARUS lebih
        // spesifik (bukan forceRootUrl global) — jangan pasang ulang tanpa
        // pertimbangkan efek ke Livewire file upload.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Akar insiden "foto harus diupload 2x": Livewire membangun URL
        // endpoint upload (`livewire.upload-file`) lewat `URL::to()` yang
        // mengandalkan deteksi base path dari request (SCRIPT_NAME). Di
        // hosting subfolder (domain.com/paccing/public) deteksi itu kadang
        // gagal tergantung cara domain diakses → URL upload kehilangan
        // prefix subfolder → 404 → kamera jatuh ke jalur cadangan
        // temp-photo. Kita override generator Livewire-nya: pakai base path
        // request kalau terdeteksi, kalau tidak fallback deterministik ke
        // APP_URL (pola sama `App\Support\Url::absolute`). Tanda tangan
        // Livewire divalidasi relatif (`hasValidRelativeSignature`), jadi
        // prefix path tidak mempengaruhi validitas.
        \Facades\Livewire\Features\SupportFileUploads\GenerateSignedUploadUrl::swap(
            new class extends GenerateSignedUploadUrl
            {
                public function signedRoute($name, $expiration, $parameters = [])
                {
                    $relative = URL::temporarySignedRoute($name, $expiration, $parameters, false);
                    $base = request()->getBaseUrl();

                    if ($base !== '') {
                        return request()->getSchemeAndHttpHost().$base.'/'.ltrim($relative, '/');
                    }

                    return rtrim((string) config('app.url'), '/').'/'.ltrim($relative, '/');
                }
            }
        );

        // Redirect login/logout panel admin memakai APP_URL eksplisit
        // (App\Support\Url::panel), bukan Filament::getUrl()/getLoginUrl()
        // yang dibangun dari root request ambient — di hosting subfolder
        // route() kadang kehilangan prefix /public sehingga setelah login
        // admin nyasar ke /admin tanpa /public (kasus sama dgn insiden
        // 18 Sep untuk teknisi). Daftar ulang kontrak di sini (boot, bukan
        // register) supaya menimpa binding bawaan FilamentServiceProvider.
        $this->app->bind(LoginResponseContract::class, LoginResponse::class);
        $this->app->bind(LogoutResponseContract::class, LogoutResponse::class);
    }
}
