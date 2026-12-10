<?php

use App\Http\Controllers\Api\SensorScanController;
use Illuminate\Support\Facades\Route;

Route::post('/sensor-scans', [SensorScanController::class, 'store'])->name('api.sensor-scans.store');
Route::get('/sensor-status', [SensorScanController::class, 'status'])->name('api.sensor-status');
