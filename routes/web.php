<?php

use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use App\Http\Controllers\System\LocaleController;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::post('/locale', [LocaleController::class, 'switch'])->name('locale.switch');


require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
require __DIR__.'/employees.php';
require __DIR__.'/attendances.php';
require __DIR__.'/projects.php';
require __DIR__.'/schedule-registrations.php';
require __DIR__.'/comparisons.php';
require __DIR__.'/expenses.php';
require __DIR__.'/accountings.php';
require __DIR__.'/overtime-requests.php';
