<?php

use App\Http\Controllers\Api\EdcIwrsController;
use Illuminate\Support\Facades\Route;

Route::prefix('edc/iwrs')->group(function (): void {
    Route::post('/randomize-and-dispense', [EdcIwrsController::class, 'randomizeAndDispense']);
    Route::post('/returns', [EdcIwrsController::class, 'recordReturn']);
    Route::post('/replacement-requests', [EdcIwrsController::class, 'submitReplacementRequest']);
    Route::post('/shipments/acknowledge', [EdcIwrsController::class, 'acknowledgeShipment']);
});
