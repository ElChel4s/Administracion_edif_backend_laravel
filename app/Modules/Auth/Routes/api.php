<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Auth\Controllers\AuthController;
use App\Http\Controllers\AuthCodeController;

/*
|--------------------------------------------------------------------------
| Auth Module Routes
|--------------------------------------------------------------------------
|
| Rutas para autenticación y gestión de usuarios
|
*/

Route::prefix('auth')->group(function () {
    // Rutas públicas
    Route::post('login', [AuthController::class, 'login']);
    Route::post('verify-code', [AuthController::class, 'verifyCode']);
    Route::post('send-code', [AuthCodeController::class, 'send']);
    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('reset-password', [AuthController::class, 'resetPassword']);
    Route::post('unlock-user-demo', [AuthController::class, 'unlockUserDemo']); // Temporal para demo
    
    // Rutas protegidas con auth:api
    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        
        // Solo admins pueden registrar nuevos usuarios y desbloquear usuarios
        Route::post('register', [AuthController::class, 'register'])->middleware('admin');
        Route::post('unlock-user', [AuthController::class, 'unlockUser'])->middleware('admin');
    });
});
