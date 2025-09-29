<?php

use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\System\AccountingController;

Route::middleware('auth')->group(function () {
    Route::get('/accountings', [AccountingController::class, 'index'])
        ->name('accountings.index');

    Route::post('/accountings/slips/upload', [AccountingController::class, 'upload'])->name('accountings.upload');
});
