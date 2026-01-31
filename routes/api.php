<?php

use App\Http\Controllers\ScanHistoryController;
use App\Http\Controllers\TruckController;
use App\Http\Middleware\ApiKeyMiddleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware(ApiKeyMiddleware::class)->group(function () {
    Route::post('/history/store-from-android-reader', [ScanHistoryController::class, 'storeFromAndroidReader']);
    Route::post('truck/create', [TruckController::class, 'create'])->name('truck.create');
    // Route::post('/history/store-from-reader/{location}/{code}/{station}', [ScanHistoryController::class, 'storeFromReader']);
    // Route::get('/history/status/{location}/{code}/{station}', [ScanHistoryController::class, 'getStatus']);


    Route::get('/history/status-by-id/{arduinoId}', [ScanHistoryController::class, 'getStatusById']);
    Route::post('/history/store-from-reader-serial/{serial}', [ScanHistoryController::class, 'storeFromReaderBySerial']);
});
