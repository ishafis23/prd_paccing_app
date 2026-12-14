<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan client 13 Des 2026: pengeluaran teknisi tidak lagi menunggu acc.
 * Data yang masih "pending" disetujui sekaligus (approved_by kosong = otomatis)
 * supaya teknisi tidak tertahan oleh catatan lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('teknisi_expenses')->where('status', 'pending')->update(['status' => 'approved']);
    }

    public function down(): void
    {
        // Sengaja kosong: status lama tidak bisa dibedakan dari yang disetujui sesudahnya.
    }
};
