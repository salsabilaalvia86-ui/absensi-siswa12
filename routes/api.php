<?php

use App\Http\Controllers\Api;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'role:admin'])
    ->prefix('admin')
    ->name('api.admin.')
    ->group(function () {
        Route::apiResource('mapel', Api\Admin\MapelController::class)
            ->parameters(['mapel' => 'mapel']);

        Route::apiResource('guru', Api\Admin\GuruController::class)
            ->parameters(['guru' => 'guru']);

        Route::get('siswa/options', [Api\Admin\SiswaController::class, 'options'])
            ->name('siswa.options');
        Route::apiResource('siswa', Api\Admin\SiswaController::class)
            ->parameters(['siswa' => 'siswa']);

        Route::get('jadwal/options', [Api\Admin\JadwalController::class, 'options'])
            ->name('jadwal.options');
        Route::apiResource('jadwal', Api\Admin\JadwalController::class)
            ->parameters(['jadwal' => 'jadwal']);

        Route::get('absensi/form', [Api\Admin\AbsensiController::class, 'form'])
            ->name('absensi.form');

        Route::apiResource('absensi', Api\Admin\AbsensiController::class)
            ->parameters(['absensi' => 'absensi']);
    });

Route::middleware(['web', 'auth', 'role:guru'])
    ->prefix('guru')
    ->name('api.guru.')
    ->group(function () {
        Route::get('absensi/form', [Api\Guru\AbsensiController::class, 'form'])
            ->name('absensi.form');

        Route::apiResource('absensi', Api\Guru\AbsensiController::class)
            ->parameters(['absensi' => 'absensi']);
    });
