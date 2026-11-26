<?php

use App\Http\Controllers\ListenController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::get('listening', [ListenController::class, 'index'])->name('listening.index');
    Route::post('listening', [ListenController::class, 'store'])->name('listening.store');
});

require __DIR__.'/settings.php';
