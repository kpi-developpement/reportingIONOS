<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Utilisateur\AccueilController;
use App\Http\Controllers\Utilisateur\DashboardController;
use Illuminate\Support\Facades\Route;

// Espace utilisateur en lecture seule. Les données (tables export_batches et users)
// sont remplies depuis le serveur interne par le script de synchronisation.

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit')->middleware('throttle:10,1');
});

Route::middleware(['auth', 'access'])->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('exports.choix'))->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Accueil : choix de la société.
    Route::get('/exports/choix', AccueilController::class)->name('exports.choix');

    // Dashboard d'une société (?societe=kyntus|tesseo).
    Route::get('/exports', DashboardController::class)->name('exports.index');
});
