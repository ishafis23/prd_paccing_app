<?php

use App\Http\Controllers\Api\OrderItemController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MitraController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\Portal\BerkasController as PortalBerkasController;
use App\Http\Controllers\PublicBerkasController;
use App\Http\Controllers\ResiController;
use App\Http\Controllers\SuratJalanController;
use App\Http\Controllers\TeknisExpenseController;
use App\Http\Controllers\TemporaryPhotoUploadController;
use App\Livewire\Auth\Login;
use App\Livewire\Mitra\Daftar as MitraDaftar;
use App\Livewire\Portal\Dashboard as PortalDashboard;
use App\Livewire\Portal\Invoice as PortalInvoice;
use App\Livewire\Portal\InvoiceDetail as PortalInvoiceDetail;
use App\Livewire\Portal\Login as PortalLogin;
use App\Livewire\Portal\Pekerjaan as PortalPekerjaan;
use App\Livewire\Portal\PekerjaanDetail as PortalPekerjaanDetail;
use App\Livewire\Portal\Unit as PortalUnit;
use App\Livewire\Teknisi\AbsensiScan;
use App\Livewire\Teknisi\Akun;
use App\Livewire\Teknisi\CapaianKerja;
use App\Livewire\Teknisi\DailyReport;
use App\Livewire\Teknisi\JadwalHariIni;
use App\Livewire\Teknisi\Keuangan;
use App\Livewire\Teknisi\LaporanPengeluaran;
use App\Livewire\Teknisi\LengkapiLaporan;
use App\Livewire\Teknisi\OrderDetail;
use App\Livewire\Teknisi\PulangCepat;
use App\Livewire\Teknisi\RiwayatAbsensi;
use App\Livewire\Teknisi\RiwayatPengerjaan;
use App\Livewire\Teknisi\SetoranTunai;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// 'web.akses:*' = bagian web yang bisa ditutup Owner lewat menu Akses Web.
Route::get('/', [LandingController::class, 'index'])->middleware('web.akses:publik')->name('landing');

// Program mitra teknisi (dev-plan/mitra/00 Fase 1): info publik + formulir pendaftaran.
Route::get('/mitra', [MitraController::class, 'landing'])->middleware('web.akses:publik')->name('mitra.landing');
Route::get('/mitra/daftar', MitraDaftar::class)->middleware('web.akses:publik')->name('mitra.daftar');
Route::get('/berkas-mitra/{mitra}/{jenis}/{index?}', [MitraController::class, 'berkas'])
    ->middleware('auth')->whereIn('jenis', ['ktp', 'selfie', 'stnk', 'alat'])->whereNumber('index')
    ->name('mitra.berkas');

Route::get('/login', Login::class)->middleware('guest')->name('login');

Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:teknisi', 'user.aktif', 'web.akses:teknisi'])->prefix('teknisi')->group(function () {
    Route::get('/', JadwalHariIni::class)->name('teknisi.jadwal');
    Route::get('/order/{order}', OrderDetail::class)->name('teknisi.order');
    // dev-plan/15: {kode?} opsional — dari scan QR (absen datang) atau
    // langsung dari menu tanpa kode (absen pulang / lihat status hari ini).
    Route::get('/absensi/{kode?}', AbsensiScan::class)->name('teknisi.absensi');
    Route::get('/riwayat-absensi', RiwayatAbsensi::class)->name('teknisi.riwayat-absensi');
    Route::get('/pulang-cepat', PulangCepat::class)->name('teknisi.pulang-cepat');
    Route::get('/riwayat', RiwayatPengerjaan::class)->name('teknisi.riwayat');
    Route::get('/lengkapi-laporan', LengkapiLaporan::class)->name('teknisi.lengkapi-laporan');
    Route::get('/capaian', CapaianKerja::class)->name('teknisi.capaian');
    Route::get('/laporan-harian', DailyReport::class)->name('teknisi.daily-report');
    Route::get('/laporan-pengeluaran', LaporanPengeluaran::class)->name('teknisi.laporan-pengeluaran');
    Route::get('/setoran', SetoranTunai::class)->name('teknisi.setoran');
    Route::get('/keuangan', Keuangan::class)->name('teknisi.keuangan');
    Route::get('/akun', Akun::class)->name('teknisi.akun');

    // Photo endpoints (Phase 03)
    Route::post('/order/{order}/photo', [PhotoController::class, 'store'])->name('teknisi.photo.store');
    Route::get('/order/{order}/photos', [PhotoController::class, 'getByOrder'])->name('teknisi.photo.index');
    Route::delete('/photo/{photo}', [PhotoController::class, 'destroy'])->name('teknisi.photo.destroy');

    // Dokumentasi video pengerjaan (revisi 14 Nov 2026 poin 13)
    Route::post('/order/{order}/video', [\App\Http\Controllers\OrderVideoController::class, 'store'])->whereNumber('order')->name('teknisi.video.store');
    Route::delete('/order/{order}/video/{video}', [\App\Http\Controllers\OrderVideoController::class, 'destroy'])->whereNumber(['order', 'video'])->name('teknisi.video.destroy');

    // Temporary Photo Upload (Real-time upload saat file dipilih)
    Route::post('/order/{order}/temp-photo', [TemporaryPhotoUploadController::class, 'store'])->name('teknisi.temp-photo.store');
    Route::get('/order/{order}/temp-photos', [TemporaryPhotoUploadController::class, 'index'])->name('teknisi.temp-photo.index');
    Route::delete('/temp-photo/{tempPhoto}', [TemporaryPhotoUploadController::class, 'destroy'])->name('teknisi.temp-photo.destroy');
    Route::post('/order/{order}/temp-photos/cleanup', [TemporaryPhotoUploadController::class, 'cleanup'])->name('teknisi.temp-photo.cleanup');

    // Expense endpoints (Phase 03)
    Route::post('/expense', [TeknisExpenseController::class, 'store'])->name('teknisi.expense.store');
    Route::get('/expenses', [TeknisExpenseController::class, 'index'])->name('teknisi.expense.index');
    Route::get('/expense/{expense}', [TeknisExpenseController::class, 'show'])->name('teknisi.expense.show');
    Route::put('/expense/{expense}', [TeknisExpenseController::class, 'update'])->name('teknisi.expense.update');
    Route::delete('/expense/{expense}', [TeknisExpenseController::class, 'destroy'])->name('teknisi.expense.destroy');
    Route::get('/expense-summary/daily', [TeknisExpenseController::class, 'dailySummary'])->name('teknisi.expense.daily-summary');
    Route::get('/expense-summary/monthly', [TeknisExpenseController::class, 'monthlySummary'])->name('teknisi.expense.monthly-summary');
});

// Resi publik (B14a) — read-only tanpa login; token acak di orders.resi_token.
Route::get('/resi/{order}/{token}', [ResiController::class, 'show'])->name('resi.show');
Route::post('/resi/{order}/{token}/ulasan', [ResiController::class, 'ulasan'])->middleware('throttle:10,1')->name('resi.ulasan');

// Surat Jalan publik (dev-plan/12 §3.12) — read-only tanpa login, khusus korporat.
Route::get('/surat-jalan/{order}/{token}', [SuratJalanController::class, 'show'])->name('surat-jalan.show');

// Portal Customer (dev-plan/12 §3.6) — guard 'customer' terpisah dari
// admin/teknisi, 1 akun login per customer (keputusan 13 Sept).
Route::get('/portal/login', PortalLogin::class)->middleware('web.akses:portal')->name('portal.login');

Route::post('/portal/logout', function () {
    Auth::guard('customer')->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('portal.login');
})->middleware('auth:customer')->name('portal.logout');

// Portal Corporate Customer (dev-plan/22) — hanya customer jenis `company`
// yang aktif (middleware portal.aktif). 1 akun per customer (Plan A).
Route::middleware(['web.akses:portal', 'auth:customer', 'portal.aktif'])->prefix('portal')->group(function () {
    Route::get('/', PortalDashboard::class)->name('portal.dashboard');
    Route::get('/pekerjaan', PortalPekerjaan::class)->name('portal.pekerjaan');
    Route::get('/pekerjaan/{order}', PortalPekerjaanDetail::class)->name('portal.pekerjaan.detail');
    Route::get('/pekerjaan/{order}/laporan.pdf', [PortalBerkasController::class, 'laporan'])->name('portal.laporan.pdf');
    Route::get('/unit', PortalUnit::class)->name('portal.unit');
    Route::get('/invoice', PortalInvoice::class)->name('portal.invoice');
    Route::get('/invoice/{invoice}', PortalInvoiceDetail::class)->name('portal.invoice.detail');
    Route::get('/invoice/{invoice}/pdf', [PortalBerkasController::class, 'invoice'])->name('portal.invoice.pdf');
});

// Laporan Pengerjaan (dev-plan/21 §6): preview HTML + PDF per order, unduh
// Laporan Bulanan. Izin per baris dicek di LaporanController.
Route::middleware(['auth', 'user.aktif'])->prefix('laporan')->group(function () {
    Route::get('/order/{order}/preview', [LaporanController::class, 'preview'])->name('laporan.preview');
    Route::get('/order/{order}/pdf', [LaporanController::class, 'pdf'])->name('laporan.pdf');
    Route::get('/bulanan/{laporan}/unduh', [LaporanController::class, 'unduhBulanan'])->name('laporan.bulanan.unduh');
});

// Invoice (dev-plan/21 §7): unduh PDF untuk admin (login, izin dicek di controller)
// + halaman publik read-only bertoken (404 bila token salah / draft / batal).
Route::middleware(['auth', 'user.aktif'])->get('/faktur/{invoice}/pdf', [InvoiceController::class, 'pdfAdmin'])->name('invoice.pdf');
Route::get('/invoice/{invoice}/{token}', [InvoiceController::class, 'publik'])->name('invoice.publik');
Route::get('/invoice/{invoice}/{token}/pdf', [InvoiceController::class, 'publikPdf'])->name('invoice.publik.pdf');

// Snapshot PDF lampiran WA (dev-plan/23 §5.4) — PUBLIK tanpa login karena
// server gateway WhatsApp yang mengunduhnya; dilindungi tanda tangan HMAC +
// kedaluwarsa (WA_PDF_SECRET) & whitelist folder snapshot.
Route::get('/berkas/publik', [PublicBerkasController::class, 'tampil'])->name('berkas.publik');

// Order Item endpoints
Route::middleware('auth')->group(function () {
    Route::put('/order-items/{orderItem}', [OrderItemController::class, 'update'])->name('order-items.update');
    Route::delete('/order-items/{orderItem}', [OrderItemController::class, 'destroy'])->name('order-items.delete');
});

// Expense endpoints (admin/material & perawatan)
Route::middleware('auth')->group(function () {
    Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
    Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.delete');
});

// Admin approval endpoints (Phase 03)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    // Expense API endpoints
    Route::post('/expense/{expense}/approve', [TeknisExpenseController::class, 'approve'])->name('admin.expense.approve');
    Route::post('/expense/{expense}/reject', [TeknisExpenseController::class, 'reject'])->name('admin.expense.reject');
    Route::get('/expenses', [TeknisExpenseController::class, 'index'])->name('admin.expense.index');
    Route::get('/expense-summary/daily', [TeknisExpenseController::class, 'dailySummary'])->name('admin.expense.daily-summary');
    Route::get('/expense-summary/monthly', [TeknisExpenseController::class, 'monthlySummary'])->name('admin.expense.monthly-summary');
});
