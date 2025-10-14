<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

// M2M (opcional, solo si querés el proxy local)
Route::post('/auth/token', [AuthController::class, 'clientCredentials']);

// Rutas protegidas por JWT de Auth0
Route::middleware('auth.jwt')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/secure/ping', fn () => response()->json(['ok' => true]));
});
