<?php

use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\System\OvertimeRequestController;

Route::middleware('auth')->group(function () {
    Route::resource('/overtime-requests', OvertimeRequestController::class);

    Route::post('/overtime-requests/{overtimeRequest}/status', [OvertimeRequestController::class, 'status'])->name('overtime-requests.status');
});
