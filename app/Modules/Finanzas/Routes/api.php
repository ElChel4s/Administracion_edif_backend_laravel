<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Finanzas\Controllers\MetodoPagoController;
use App\Modules\Finanzas\Controllers\TransaccionController;
use App\Modules\Finanzas\Controllers\FacturaController;

Route::prefix('finanzas')->group(function () {
    // metodos de pago
    Route::get('metodos', [MetodoPagoController::class, 'index']);
    Route::middleware([\App\Http\Middleware\JwtMiddleware::class, \App\Http\Middleware\IsAdmin::class])->group(function () {
        Route::post('metodos', [MetodoPagoController::class, 'store']);
        Route::put('metodos/{id}', [MetodoPagoController::class, 'update']);
        Route::delete('metodos/{id}', [MetodoPagoController::class, 'destroy']);
    });

    // transacciones
    Route::get('transacciones', [TransaccionController::class, 'index']);
    Route::get('transacciones/{id}', [TransaccionController::class, 'show']);
    Route::middleware([\App\Http\Middleware\JwtMiddleware::class, \App\Http\Middleware\IsAdmin::class])->post('transacciones', [TransaccionController::class, 'store']);

    // facturas
    Route::get('facturas', [FacturaController::class, 'index']);
    Route::get('facturas/{id}', [FacturaController::class, 'show']);
    Route::middleware([\App\Http\Middleware\JwtMiddleware::class, \App\Http\Middleware\IsAdmin::class])->post('facturas', [FacturaController::class, 'store']);
    Route::middleware([\App\Http\Middleware\JwtMiddleware::class, \App\Http\Middleware\IsAdmin::class])->post('facturas/{id}/pay', [FacturaController::class, 'pay']);
});
