<?php

use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\System\ProjectController;
use App\Http\Controllers\System\EmployeeController;

Route::middleware('auth')->group(function () {
    Route::resource('/projects', ProjectController::class);
});
