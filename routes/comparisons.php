<?php

use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\System\ComparisonController;

Route::middleware('auth')->group(function () {
    Route::resource('/comparisons', ComparisonController::class);
    Route::get('/comparisons/calendar/view', [ComparisonController::class, 'indexCalendarView'])
        ->name('comparisons.calendar');
});
