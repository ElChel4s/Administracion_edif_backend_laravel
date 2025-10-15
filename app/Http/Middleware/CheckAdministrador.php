<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAdministrador
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // El middleware auth:api ya verificó la autenticación
        // Solo verificamos el rol aquí
        $user = auth('api')->user();
        
        // Verificar si el usuario es administrador
        if (!$user || $user->tipo_usuario !== 'Administrador') {
            return response()->json([
                'error' => 'No autorizado. Solo administradores pueden acceder a este recurso.'
            ], 403);
        }
        
        return $next($request);
    }
}
