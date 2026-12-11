<?php

use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\VenuePerformanceController;
use App\Http\Controllers\Api\VenueReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes (all automatically prefixed with /api by bootstrap/app.php)
|--------------------------------------------------------------------------
| throttle:60,1 = max 60 requests per minute per client (basic abuse protection).
*/
Route::middleware('throttle:60,1')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login');

    // API 2 - Venue Reports (booking counts, filters, pagination, top/bottom N)
    Route::get('reports/venues', [VenueReportController::class, 'index'])->name('reports.venues');

    // API 3 - Venue Performance & Ranking (monthly category + dense rank)
    Route::get('reports/venues/performance', [VenuePerformanceController::class, 'index'])->name('reports.venues.performance');

    Route::middleware('auth:sanctum')->group(function () {
        // API 1 - Reserve Slot (exclusive booking)
        Route::post('bookings', [BookingController::class, 'store'])->name('bookings.store');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    });
});
