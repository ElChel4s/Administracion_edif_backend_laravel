<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Auth\Controllers\AuthController;

/*
|--------------------------------------------------------------------------
| Auth Module Routes
|--------------------------------------------------------------------------
|
| Rutas para autenticación y gestión de usuarios
|
*/

Route::prefix('auth')->group(function () {
    // Rutas públicas (sin autenticación)
    Route::post('login', [AuthController::class, 'login']);
    
    // Rutas protegidas (requieren JWT)
    Route::middleware(\App\Http\Middleware\JwtMiddleware::class)->group(function () {
        // Solo administradores autenticados pueden registrar nuevos usuarios
        Route::post('register', [AuthController::class, 'register']);
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::post('refresh', [AuthController::class, 'refresh']);
    });
});
