<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Log;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Incluir rutas del módulo Auth
Route::prefix('v1')->middleware('api')->group(function () {
    Log::info('Loading Auth module routes');
    include __DIR__ . '/../app/Modules/Auth/Routes/api.php';
    Log::info('Loading Propiedades module routes');
    include_once __DIR__ . '/../app/Modules/Propiedades/Routes/api.php';
    Log::info('Loading Finanzas module routes');
    include_once __DIR__ . '/../app/Modules/Finanzas/Routes/api.php';
});

// Ruta de prueba
Route::get('/test', function () {
    return response()->json([
        'message' => 'API de Administración de Edificios funcionando correctamente',
        'version' => '1.0.0',
        'timestamp' => now()
    ]);
});