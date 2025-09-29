<?php

use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\System\ExpenseController;

Route::middleware('auth')->group(function () {
    Route::resource('/expenses', ExpenseController::class);

    Route::post('/expenses/{expense}/status', [ExpenseController::class, 'status'])->name('expenses.status');
});
