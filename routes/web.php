<?php

use App\Http\Controllers\ListenController;
use App\Http\Controllers\SuggestionController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::get('listening', [ListenController::class, 'index'])->name('listening.index');
    Route::post('listening', [ListenController::class, 'store'])->name('listening.store');
    Route::patch('suggestions/{suggestion}', [SuggestionController::class, 'update'])->name('suggestions.update');
    Route::post('suggestions/{suggestion}/approve', [SuggestionController::class, 'approve'])->name('suggestions.approve');
    Route::post('suggestions/{suggestion}/dismiss', [SuggestionController::class, 'dismiss'])->name('suggestions.dismiss');
});

require __DIR__.'/settings.php';
