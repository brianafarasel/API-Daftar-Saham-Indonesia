<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\SahamController;
use App\Http\Controllers\StatistikController;
use App\Http\Controllers\UjiController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'message' => 'API Daftar Saham Indonesia',
    ]);
});

// ---------- Autentikasi (publik) ----------
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// ---------- Baca data (publik) ----------
// Urutan penting: rute statis (cari, teratas) harus sebelum {kode}
Route::get('/saham', [SahamController::class, 'index']);
Route::get('/saham/cari', [SahamController::class, 'cari']);
Route::get('/saham/teratas', [SahamController::class, 'teratas']);
Route::get('/saham/{kode}', [SahamController::class, 'show'])->where('kode', '[A-Za-z0-9]+');

Route::get('/statistik/sektor', [StatistikController::class, 'sektor']);
Route::get('/statistik/tahun', [StatistikController::class, 'tahun']);

// ---------- Endpoint demo (hanya di lingkungan lokal) ----------
if (app()->environment('local')) {
    Route::get('/uji/lambat', [UjiController::class, 'lambat']);
    Route::get('/uji/error', [UjiController::class, 'error']);
}

// ---------- Wajib login (token Bearer) ----------
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/saham', [SahamController::class, 'store']);
    Route::put('/saham/{kode}', [SahamController::class, 'update'])->where('kode', '[A-Za-z0-9]+');
    Route::delete('/saham/{kode}', [SahamController::class, 'destroy'])->where('kode', '[A-Za-z0-9]+');

    // Monitoring: Latency, Traffic, Errors, Saturation
    Route::prefix('monitoring')->group(function () {
        Route::get('/ringkasan', [MonitoringController::class, 'ringkasan']);
        Route::get('/latency', [MonitoringController::class, 'latency']);
        Route::get('/traffic', [MonitoringController::class, 'traffic']);
        Route::get('/errors', [MonitoringController::class, 'errors']);
        Route::get('/saturation', [MonitoringController::class, 'saturation']);
        Route::get('/log', [MonitoringController::class, 'log']);
    });
});
