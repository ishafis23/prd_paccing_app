<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_access_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('teknisi_buka')->default(true);
            $table->boolean('portal_buka')->default(true);
            $table->boolean('publik_buka')->default(true);
            $table->string('pesan', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_access_settings');
    }
};
