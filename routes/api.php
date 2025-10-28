<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CompressorDataController;

Route::get('/realtime', [CompressorDataController::class,'getRealtimeData']);
Route::get('/anomaly-scatter', [CompressorDataController::class,'anomalyScatter']);
