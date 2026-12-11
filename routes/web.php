<?php

use App\Http\Controllers\ReportDashboardController;
use Illuminate\Support\Facades\Route;

// Bonus: a simple server-rendered page that visualises the reports.
Route::redirect('/', '/reports');
Route::get('/reports', ReportDashboardController::class)->name('reports.dashboard');
