<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Propiedades\Controllers\DepartamentoController;
use App\Modules\Propiedades\Controllers\ContratoController;
use App\Modules\Propiedades\Controllers\ReservaAreaController;

Route::prefix('propiedades')->group(function () {
    // Public reads
    Route::get('departamentos', [DepartamentoController::class, 'index']);
    Route::get('departamentos/{id}', [DepartamentoController::class, 'show']);
    Route::get('contratos', [ContratoController::class, 'index']);
    Route::get('areas', [ReservaAreaController::class, 'areas']);
    Route::get('reservas', [ReservaAreaController::class, 'index']);

    // Protected: departamentos and contratos modifications require Admin
    Route::middleware([
        \App\Http\Middleware\JwtMiddleware::class,
        \App\Http\Middleware\IsAdmin::class
    ])->group(function () {
        Route::post('departamentos', [DepartamentoController::class, 'store']);
        Route::put('departamentos/{id}', [DepartamentoController::class, 'update']);
        Route::delete('departamentos/{id}', [DepartamentoController::class, 'destroy']);

        Route::post('contratos', [ContratoController::class, 'store']);
    });

    // Reservas: creation requires authentication (any logged user)
    Route::middleware(\App\Http\Middleware\JwtMiddleware::class)->group(function () {
        Route::post('reservas', [ReservaAreaController::class, 'store']);
    });
});
