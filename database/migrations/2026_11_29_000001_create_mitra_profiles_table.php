<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // dev-plan/mitra/00 §4.1 — pendaftaran & kelayakan mitra teknisi.
        // user_id terisi setelah admin membuatkan akun (calon mitra belum punya akun saat mendaftar).
        Schema::create('mitra_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('status', 30)->default('pendaftaran')->index();
            $table->text('status_alasan')->nullable();

            $table->string('nama');
            $table->string('no_wa', 20)->index();
            $table->string('email')->nullable();
            $table->string('nik', 16)->index();
            $table->text('alamat');
            $table->json('area_layanan');

            $table->unsignedTinyInteger('pengalaman_tahun');
            $table->json('keahlian');
            $table->text('pengalaman_catatan')->nullable();

            $table->string('kendaraan_jenis', 20);
            $table->string('kendaraan_plat', 20);
            $table->json('alat')->nullable();
            $table->string('alat_lainnya')->nullable();

            // Berkas disimpan di disk privat (bukan public) — berisi data pribadi.
            $table->string('foto_ktp');
            $table->string('foto_selfie');
            $table->string('foto_stnk')->nullable();
            $table->json('foto_alat')->nullable();

            $table->string('bank_nama', 50)->nullable();
            $table->string('bank_no_rekening', 30)->nullable();
            $table->string('bank_atas_nama')->nullable();

            $table->timestamp('persetujuan_data_pada')->nullable();
            $table->string('ip_pendaftar', 45)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('mitra_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mitra_profile_id')->constrained()->cascadeOnDelete();
            $table->string('dari', 30)->nullable();
            $table->string('ke', 30);
            $table->text('alasan')->nullable();
            $table->foreignId('oleh_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mitra_status_logs');
        Schema::dropIfExists('mitra_profiles');
    }
};
