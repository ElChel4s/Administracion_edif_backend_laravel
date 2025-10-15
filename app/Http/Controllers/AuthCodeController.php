<?php

namespace App\Http\Controllers;

use App\Mail\AuthCodeMail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

class AuthCodeController extends Controller
{
    public function send(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $validator->errors()
            ], 422);
        }

        $email = $request->input('email');

        // Generar código de 6 dígitos numéricos
        $code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

        // Guardar en cache por 10 minutos
        $cacheKey = 'auth_code_' . md5($email);
        Cache::put($cacheKey, $code, now()->addMinutes(10));

        // Enviar correo
        Mail::to($email)->send(new AuthCodeMail($code));

        return response()->json([
            'success' => true,
            'message' => 'Código enviado al correo (si la dirección existe).',
            'ttl_minutes' => 10
        ]);
    }
}
