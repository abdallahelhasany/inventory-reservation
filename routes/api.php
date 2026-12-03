<?php

use App\Http\Controllers\Api\ReservationApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['api.token', 'throttle:api'])->group(function () {
    Route::get('stock', [ReservationApiController::class, 'stock']);
    Route::post('reservations', [ReservationApiController::class, 'store']);
    Route::get('reservations/{uuid}', [ReservationApiController::class, 'show']);
    Route::post('reservations/{uuid}/commit', [ReservationApiController::class, 'commit']);
    Route::delete('reservations/{uuid}', [ReservationApiController::class, 'release']);
});
