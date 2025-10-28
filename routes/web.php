<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CompressorDataController;
use App\Http\Controllers\DashboardController;



Route::get('/', [CompressorDataController::class,'index'])->name('dashboard');
Route::get('/anomaly', [CompressorDataController::class,'anomaly'])->name('anomaly');
Route::get('/reports', [CompressorDataController::class,'reports'])->name('reports');
Route::get('/system', [CompressorDataController::class,'system'])->name('system');
Route::get('/about', [CompressorDataController::class,'about'])->name('about');
Route::get('/compressor/{id}', [CompressorDataController::class,'compressorDetail'])->name('compressor.detail');

Route::get('/export', [CompressorDataController::class,'export'])->name('export');
Route::get('/export/anomaly', [CompressorDataController::class,'exportAnomaly'])->name('export.anomaly');

Route::get('/compressor/generate-dummy', [CompressorDataController::class,'generateDummy'])->name('generate.dummy');

// API endpoints (also in web if you prefer)
Route::get('/data/latest', [CompressorDataController::class,'latest'])->name('data.latest');
Route::get('/api/realtime', [CompressorDataController::class,'getRealtimeData'])->name('api.realtime');
Route::get('/api/latest-pressure', [CompressorDataController::class,'getLatestPressure'])->name('api.latest_pressure');
Route::get('/api/anomaly-scatter', [CompressorDataController::class,'anomalyScatter'])->name('api.anomaly_scatter');

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/anomaly', [CompressorDataController::class, 'anomaly'])->name('anomaly');
Route::get('/generate-dummy', [CompressorDataController::class, 'generateDummy'])->name('generate.dummy');

