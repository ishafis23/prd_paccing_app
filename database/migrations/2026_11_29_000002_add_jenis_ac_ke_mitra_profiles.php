<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jenis AC yang dikuasai calon mitra (split, standing, cassette, vrv).
        Schema::table('mitra_profiles', function (Blueprint $table) {
            $table->json('jenis_ac')->nullable()->after('keahlian');
        });

        // Keahlian "isi/tambah freon" diganti "service kebocoran" (req 29 Nov 2026).
        DB::table('mitra_profiles')->whereJsonContains('keahlian', 'tambah_freon')->orderBy('id')
            ->each(function ($row) {
                $keahlian = array_values(array_unique(array_map(
                    fn ($k) => $k === 'tambah_freon' ? 'service_kebocoran' : $k,
                    json_decode($row->keahlian, true) ?: []
                )));
                DB::table('mitra_profiles')->where('id', $row->id)->update(['keahlian' => json_encode($keahlian)]);
            });
    }

    public function down(): void
    {
        Schema::table('mitra_profiles', function (Blueprint $table) {
            $table->dropColumn('jenis_ac');
        });
    }
};
