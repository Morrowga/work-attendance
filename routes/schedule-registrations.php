<?php

use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\System\ScheduleRegistrationController;

Route::middleware('auth')->group(function () {
    Route::resource('/schedule-registrations', ScheduleRegistrationController::class);
});
