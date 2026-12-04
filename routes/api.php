<?php

use App\Http\Controllers\Api\SyncController;
use App\Http\Middleware\VerifySyncSignature;
use Illuminate\Support\Facades\Route;

// Réception des données envoyées par l'application interne (10.10.10.25).
// Pas de session ni de CSRF : la requête est authentifiée par une signature HMAC (SYNC_SECRET).
Route::post('/sync', SyncController::class)
    ->middleware([VerifySyncSignature::class, 'throttle:30,1'])
    ->name('api.sync');
