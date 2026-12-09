<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_logs', function (Blueprint $t) {
            $t->id();
            $t->string('method', 10);
            $t->string('endpoint');                       // pola rute, mis. api/saham/{kode}
            $t->string('path');                           // path asli, mis. api/saham/BBCA
            $t->unsignedSmallInteger('status_code');
            $t->decimal('latency_ms', 10, 2);             // LATENCY
            $t->decimal('memory_mb', 8, 2);               // SATURATION (memori per request)
            $t->decimal('memory_percent', 5, 2)->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('user_agent')->nullable();
            $t->string('pesan_error', 500)->nullable();   // ERRORS
            $t->timestamp('created_at')->useCurrent();    // TRAFFIC dihitung dari waktu ini

            $t->index('created_at');
            $t->index('status_code');
            $t->index('endpoint');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_logs');
    }
};
