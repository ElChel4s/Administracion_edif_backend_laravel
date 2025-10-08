<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Modules\Auth\Models\Usuario;

class IsAdmin
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth('api')->user();
        if (!$user || !($user instanceof Usuario) || !$user->esAdministrador()) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado: se requiere rol Administrador'
            ], 403);
        }

        return $next($request);
    }
}
