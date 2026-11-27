<?php

use App\Http\Controllers\ListenController;
use App\Http\Controllers\SuggestionController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return to_route('listening.index');
    }

    return to_route('login');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::get('listening', [ListenController::class, 'index'])->name('listening.index');
    Route::post('listening', [ListenController::class, 'store'])->name('listening.store');
    Route::post('mentions/{mention}/suggestion', [SuggestionController::class, 'store'])->name('suggestions.store');
    Route::patch('suggestions/{suggestion}', [SuggestionController::class, 'update'])->name('suggestions.update');
    Route::post('suggestions/{suggestion}/approve', [SuggestionController::class, 'approve'])->name('suggestions.approve');
    Route::post('suggestions/{suggestion}/dismiss', [SuggestionController::class, 'dismiss'])->name('suggestions.dismiss');
});

require __DIR__.'/settings.php';
