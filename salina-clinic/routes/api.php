<?php

use App\Http\Controllers\Pegawai\AuthController;
use App\Http\Controllers\Publik\LayananController;
use App\Http\Controllers\Publik\PendaftaranController as PendaftaranPublik;
use App\Http\Controllers\Resepsionis\AntrianController;
use App\Http\Controllers\Resepsionis\DashboardController;
use App\Http\Controllers\Resepsionis\JadwalController;
use App\Http\Controllers\Resepsionis\PasienController;
use App\Http\Controllers\Resepsionis\ValidasiController;
use App\Http\Middleware\CekIzin;
use App\Http\Middleware\ForceJson;
use Illuminate\Support\Facades\Route;

Route::middleware(ForceJson::class)->group(function () {

    // ---- Publik: alur pendaftaran pasien (4 langkah) ----
    Route::middleware('throttle:60,1')->group(function () {
        Route::get('layanan', [LayananController::class, 'index']);
        Route::get('layanan/{layanan}/tanggal', [LayananController::class, 'tanggal']);
        Route::get('layanan/{layanan}/dokter', [LayananController::class, 'dokter']);
        Route::get('jadwal/{jadwal}/slot', [LayananController::class, 'slot']);
    });
    Route::post('pendaftaran', [PendaftaranPublik::class, 'store'])->middleware('throttle:20,1');
    Route::middleware('throttle:30,1')->group(function () {
        Route::get('pendaftaran/{kode}', [PendaftaranPublik::class, 'show']);
        Route::post('pendaftaran/{kode}/batal', [PendaftaranPublik::class, 'batal']);
    });

    // ---- Pegawai ----
    Route::post('pegawai/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('pegawai/me', [AuthController::class, 'me']);
        Route::post('pegawai/logout', [AuthController::class, 'logout']);

        Route::prefix('resepsionis')->group(function () {
            Route::middleware(CekIzin::class.':antrian.lihat')->group(function () {
                Route::get('dashboard', DashboardController::class);
                Route::get('antrian', [AntrianController::class, 'index']);
                Route::get('antrian/{antrian}', [AntrianController::class, 'show']);
            });

            Route::middleware(CekIzin::class.':antrian.kelola')->group(function () {
                Route::post('antrian/{antrian}/panggil', [AntrianController::class, 'panggil']);
                Route::post('antrian/{antrian}/panggil-ulang', [AntrianController::class, 'panggilUlang']);
                Route::post('antrian/{antrian}/lewati', [AntrianController::class, 'lewati']);
                Route::patch('antrian/{antrian}/status', [AntrianController::class, 'ubahStatus']);
                Route::post('layanan/{layanan}/panggil-berikutnya', [AntrianController::class, 'panggilBerikutnya']);
            });

            Route::middleware(CekIzin::class.':pendaftaran.validasi')->group(function () {
                Route::get('pendaftaran/cari', [ValidasiController::class, 'cari']);
                Route::post('pendaftaran/{pendaftaran}/validasi', [ValidasiController::class, 'validasi']);
            });

            Route::middleware(CekIzin::class.':pasien.lihat')->group(function () {
                Route::get('pasien', [PasienController::class, 'index']);
                Route::get('pasien/{pasien}', [PasienController::class, 'show']);
            });

            Route::get('jadwal', JadwalController::class)->middleware(CekIzin::class.':jadwal.lihat');
        });
    });
});
