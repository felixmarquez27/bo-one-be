<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AzureAuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth0UserController;

// ⚠️ Protegé estas rutas con tu middleware y/o RBAC interno
Route::prefix('auth0/users')->group(function () {
    Route::post('/',          [Auth0UserController::class, 'store']);      // crear usuario
    Route::get('/',           [Auth0UserController::class, 'index']);      // listar/buscar
    Route::get('{id}',        [Auth0UserController::class, 'show']);       // obtener
    Route::patch('/',         [Auth0UserController::class, 'update']);     // actualizar
    Route::delete('{id}',     [Auth0UserController::class, 'destroy']);    // borrar

    Route::post('{id}/block',   [Auth0UserController::class, 'block']);    // bloquear
    Route::post('{id}/unblock', [Auth0UserController::class, 'unblock']);  // desbloquear

    Route::post('{id}/roles',   [Auth0UserController::class, 'assignRoles']);  // asignar
    Route::delete('{id}/roles', [Auth0UserController::class, 'removeRoles']);  // quitar
});

Route::post('/auth/login',   [AuthController::class, 'login']);
Route::post('/auth/token',   [AuthController::class, 'clientCredentials']);
Route::post('/auth/refresh', [AuthController::class, 'refresh']);
Route::post('/auth/logout',  [AuthController::class, 'logout']);

Route::get('/is-alive', function () {
    return response()->json(['message' => 'is alive']);
});

Route::middleware('auth.jwt')->get('/me', [AuthController::class, 'me']);

// Rutas para autenticación con Azure
Route::prefix('auth/azure')->middleware(['web'])->group(function () {
    Route::get('/', [AzureAuthController::class, 'redirectToAzure'])->name('auth.azure.login');  // Iniciar sesión con Azure
    Route::get('/callback', [AzureAuthController::class, 'handleAzureCallback']); // Callback después del login
    Route::get('/logout', [AzureAuthController::class, 'logout'])->name('auth.azure.logout');   // Cerrar sesión
});
