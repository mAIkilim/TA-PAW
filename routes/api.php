<?php

use App\Http\Controllers\Api\KonserController;
use App\Http\Controllers\Api\LaporanController as ApiLaporanController;
use App\Http\Controllers\Api\PesananController;
use App\Http\Controllers\Api\TokenController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware([\App\Http\Middleware\AdminApiAuthentication::class, 'auth:sanctum']);

// API publik TiketWar (modul API dan Autentikasi, kelas)
Route::get('/konser', [KonserController::class, 'index'])
    ->name('api.konser.index');
Route::get('/konser/{konser}', [KonserController::class, 'show'])
    ->whereNumber('konser')->name('api.konser.show');
Route::post('/konser/{konser}/pesanan', [PesananController::class, 'store'])
    ->whereNumber('konser')->middleware(\App\Http\Middleware\BookingRateLimit::class)->name('api.pesanan.store');
Route::get('/pesanan/cek/{kode?}', [PesananController::class, 'cek'])
    ->middleware('throttle:order-lookup')->name('api.pesanan.cek');

// Token admin (Tugas Rumah: Sanctum dan Audit Keamanan)
Route::post('/login', [TokenController::class, 'store'])
    ->middleware('throttle:login')->name('api.login');
Route::middleware([\App\Http\Middleware\AdminApiAuthentication::class, 'auth:sanctum'])->group(function () {
    Route::post('/logout', [TokenController::class, 'destroy'])
        ->name('api.logout');
    Route::get('/admin/pesanan', [PesananController::class, 'index'])
        ->middleware('abilities:pesanan:baca')
        ->name('api.admin.pesanan.index');
    Route::get('/admin/laporan', [ApiLaporanController::class, 'index'])
        ->middleware('abilities:laporan:baca')->name('api.admin.laporan.index');

    // Kelola konser untuk admin
    Route::post('/konser', [KonserController::class, 'store'])
        ->middleware('abilities:konser:buat')->name('api.konser.store');
    Route::put('/konser/{konser}', [KonserController::class, 'update'])
        ->whereNumber('konser')->middleware('abilities:konser:ubah')->name('api.konser.update');
    Route::delete('/konser/{konser}', [KonserController::class, 'destroy'])
        ->whereNumber('konser')->middleware('abilities:konser:hapus')->name('api.konser.destroy');

    // Kelola status pesanan untuk admin
    Route::patch('/pesanan/{pesanan}/bayar', [PesananController::class, 'bayar'])
        ->whereNumber('pesanan')->middleware('abilities:pesanan:bayar')->name('api.pesanan.bayar');
    Route::patch('/pesanan/{pesanan}/batal', [PesananController::class, 'batal'])
        ->whereNumber('pesanan')->middleware('abilities:pesanan:batal')->name('api.pesanan.batal');
});
