<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'create'])->name('login');
    Route::post('login', [AuthController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/', [StockController::class, 'index'])->name('stock.index');
    Route::post('stock/{stockLevel}/adjust', [StockController::class, 'adjust'])->name('stock.adjust');
    Route::get('products/{product}', [ProductController::class, 'show'])->name('products.show');

    Route::get('checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('reservations/{reservation}', [ReservationController::class, 'show'])->name('reservations.show');
    Route::get('reservations/{reservation}/status', [ReservationController::class, 'status'])->name('reservations.status');
    Route::post('reservations/{reservation}/commit', [ReservationController::class, 'commit'])->name('reservations.commit');
    Route::post('reservations/{reservation}/release', [ReservationController::class, 'release'])->name('reservations.release');

    Route::get('events', [EventController::class, 'index'])->name('events.index');
});
