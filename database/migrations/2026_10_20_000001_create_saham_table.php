<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saham', function (Blueprint $t) {
            $t->string('kode', 10)->primary();              // Code
            $t->string('nama');                             // Name
            $t->date('tanggal_pencatatan')->nullable();     // ListingDate
            $t->unsignedSmallInteger('tahun_pencatatan')->nullable()->index();
            $t->unsignedBigInteger('jumlah_saham')->default(0);   // Shares (jumlah lembar saham)
            $t->string('papan_pencatatan', 50)->index();    // ListingBoard
            $t->string('sektor', 100)->index();             // Sector
            $t->decimal('harga_terakhir', 14, 2)->nullable();     // LastPrice
            $t->unsignedBigInteger('kapitalisasi_pasar')->nullable(); // MarketCap
            $t->date('terakhir_diperbarui')->nullable();    // DailyLastUpdated
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saham');
    }
};
