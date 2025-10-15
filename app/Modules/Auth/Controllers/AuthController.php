<?php

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Models\Usuario;
use App\Modules\Auth\Requests\LoginRequest;
use App\Modules\Auth\Requests\RegisterRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Tymon\JWTAuth\Facades\JWTAuth;
use App\Mail\AuthCodeMail;
use App\Mail\PasswordResetCodeMail;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/v1/auth/login",
     *     tags={"Auth"},
     *     summary="Iniciar sesión",
     *     description="Autenticar usuario y obtener token JWT",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(property="email", type="string", format="email", example="admin@edificio.com"),
     *             @OA\Property(property="password", type="string", format="password", example="password123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login exitoso",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Login exitoso"),
     *             @OA\Property(property="token", type="string", example="eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."),
     *             @OA\Property(property="token_type", type="string", example="bearer"),
     *             @OA\Property(property="expires_in", type="integer", example=3600),
     *             @OA\Property(property="user", type="object",
     *                 @OA\Property(property="id_usuario", type="integer", example=1),
     *                 @OA\Property(property="nombre", type="string", example="Juan"),
     *                 @OA\Property(property="apellido", type="string", example="Pérez"),
     *                 @OA\Property(property="email", type="string", example="admin@edificio.com"),
     *                 @OA\Property(property="tipo_usuario", type="string", example="Administrador")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Credenciales inválidas",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Credenciales inválidas")
     *         )
     *     )
     * )
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->only('email', 'password');
        // Log attempt (no password)
        Log::info('auth.login.attempt', ['email' => $credentials['email'], 'ip' => request()->ip()]);
        
        // Buscar usuario por email
        $usuario = Usuario::where('email', $credentials['email'])->first();
        
        // Verificar si el usuario existe
        if (!$usuario) {
            Log::warning('auth.login.failed', ['email' => $credentials['email'], 'ip' => request()->ip(), 'reason' => 'user_not_found']);
            return response()->json([
                'success' => false,
                'message' => 'Credenciales inválidas'
            ], 401);
        }

        // Verificar si la cuenta está bloqueada por intentos fallidos
        if ($usuario->intentos_fallidos >= 4) {
            Log::warning('auth.login.blocked', ['email' => $credentials['email'], 'intentos_fallidos' => $usuario->intentos_fallidos]);
            return response()->json([
                'success' => false,
                'message' => 'Cuenta bloqueada por múltiples intentos fallidos. Contacta con un administrador para desbloquear tu cuenta.',
                'intentos_fallidos' => $usuario->intentos_fallidos,
                'cuenta_bloqueada' => true
            ], 403);
        }

        // Verificar contraseña
        if (!Hash::check($credentials['password'], $usuario->password_hash)) {
            // Incrementar intentos fallidos
            $usuario->increment('intentos_fallidos');
            
            $intentosRestantes = 4 - $usuario->intentos_fallidos;
            
            Log::warning('auth.login.failed', [
                'email' => $credentials['email'], 
                'ip' => request()->ip(), 
                'reason' => 'invalid_password',
                'intentos_fallidos' => $usuario->intentos_fallidos
            ]);

            if ($usuario->intentos_fallidos >= 4) {
                return response()->json([
                    'success' => false,
                    'message' => 'Contraseña incorrecta. Tu cuenta ha sido bloqueada por múltiples intentos fallidos. Contacta con un administrador.',
                    'intentos_fallidos' => $usuario->intentos_fallidos,
                    'cuenta_bloqueada' => true
                ], 403);
            }

            return response()->json([
                'success' => false,
                'message' => "Contraseña incorrecta. Te quedan {$intentosRestantes} intentos antes del bloqueo.",
                'intentos_fallidos' => $usuario->intentos_fallidos,
                'intentos_restantes' => $intentosRestantes
            ], 401);
        }

        if (!$usuario->activo) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario inactivo'
            ], 401);
        }

        // Credenciales correctas - resetear intentos fallidos
        $usuario->update(['intentos_fallidos' => 0]);

        // Credenciales correctas - enviar código de verificación
        Log::info('auth.login.credentials_valid', ['id_usuario' => $usuario->id_usuario, 'email' => $usuario->email]);
        
        // Generar código de verificación de 6 dígitos
        $code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        
        // Guardar código directamente en la tabla usuarios con expiración de 10 minutos
        $usuario->update([
            'codigo_verificacion' => $code,
            'codigo_expira_en' => now()->addMinutes(10)
        ]);

        // Enviar código por correo
        \Illuminate\Support\Facades\Mail::to($usuario->email)->send(new \App\Mail\AuthCodeMail($code));

        return response()->json([
            'success' => true,
            'message' => 'Credenciales correctas. Se ha enviado un código de verificación a tu correo.',
            'next_step' => 'verify_code',
            'email' => $usuario->email,
            'expires_in_minutes' => 10
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/auth/register",
     *     tags={"Auth"},
     *     summary="Registrar nuevo usuario (Solo Administradores)",
     *     description="Crear una nueva cuenta de usuario. Requiere autenticación con token JWT y rol de Administrador.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"nombre","email","password","password_confirmation","tipo_usuario"},
     *             @OA\Property(property="nombre", type="string", example="Juan"),
     *             @OA\Property(property="apellido", type="string", example="Pérez"),
     *             @OA\Property(property="ci", type="string", example="12345678", description="Cédula de identidad (opcional)"),
     *             @OA\Property(property="email", type="string", format="email", example="juan@edificio.com"),
     *             @OA\Property(property="password", type="string", format="password", example="password123"),
     *             @OA\Property(property="password_confirmation", type="string", format="password", example="password123", description="Debe coincidir con password"),
     *             @OA\Property(property="telefono", type="string", example="1234567890"),
     *             @OA\Property(property="tipo_usuario", type="string", enum={"Administrador", "Residente", "Visitante"}, example="Residente"),
     *             @OA\Property(property="id_departamento", type="integer", example=1, description="Requerido para Residente y Visitante"),
     *             @OA\Property(property="fecha_mudanza", type="string", format="date", example="2025-01-15", description="Opcional para Residente"),
     *             @OA\Property(property="motivo_visita", type="string", example="Reunión familiar", description="Opcional para Visitante"),
     *             @OA\Property(property="fecha_entrada", type="string", format="datetime", example="2025-01-15 14:00:00", description="Opcional para Visitante")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Usuario creado exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Usuario registrado exitosamente"),
     *             @OA\Property(property="user", type="object",
     *                 @OA\Property(property="id_usuario", type="integer", example=1),
     *                 @OA\Property(property="nombre", type="string", example="Juan"),
     *                 @OA\Property(property="apellido", type="string", example="Pérez"),
     *                 @OA\Property(property="email", type="string", example="juan@edificio.com"),
     *                 @OA\Property(property="tipo_usuario", type="string", example="Residente"),
     *                 @OA\Property(property="activo", type="boolean", example=true),
     *                 @OA\Property(property="fecha_registro", type="string", format="datetime")
     *             ),
     *             @OA\Property(property="roles", type="object", description="Información adicional del rol creado")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="No autenticado - Token no proporcionado o inválido",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="No autorizado - Se requiere rol de Administrador",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Acceso denegado. Solo administradores pueden registrar usuarios.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Error de validación",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="The given data was invalid."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error interno del servidor",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Error al crear usuario"),
     *             @OA\Property(property="error", type="string")
     *         )
     *     )
     * )
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Crear el nuevo usuario
            $usuario = Usuario::create([
                'nombre' => $request->nombre,
                'apellido' => $request->apellido,
                'ci' => $request->input('ci'),
                'email' => $request->email,
                'password_hash' => Hash::make($request->password),
                'telefono' => $request->telefono,
                'tipo_usuario' => $request->tipo_usuario,
                'fecha_registro' => now(),
                'activo' => true
            ]);

            // Crear registros adicionales según el tipo de usuario
            $roleData = [];

            if ($usuario->tipo_usuario === Usuario::TIPO_RESIDENTE && $request->filled('id_departamento')) {
                $residente = \App\Modules\Auth\Models\Residente::create([
                    'id_usuario' => $usuario->id_usuario,
                    'id_departamento' => $request->input('id_departamento'),
                    'fecha_mudanza' => $request->input('fecha_mudanza')
                ]);
                $roleData['residente'] = $residente->toArray();
            }

            if ($usuario->tipo_usuario === Usuario::TIPO_ADMINISTRADOR) {
                $admin = \App\Modules\Auth\Models\Administrador::create([
                    'id_usuario' => $usuario->id_usuario,
                    'fecha_inicio_rol' => now()
                ]);
                $roleData['administrador'] = $admin->toArray();
            }

            if ($usuario->tipo_usuario === Usuario::TIPO_VISITANTE && $request->filled('id_departamento')) {
                $visitante = \App\Modules\Auth\Models\Visitante::create([
                    'id_usuario' => $usuario->id_usuario,
                    'id_departamento' => $request->input('id_departamento'),
                    'motivo_visita' => $request->input('motivo_visita'),
                    'fecha_entrada' => $request->input('fecha_entrada', now())
                ]);
                $roleData['visitante'] = $visitante->toArray();
            }

            DB::commit();

            // Respuesta exitosa
            return response()->json([
                'success' => true,
                'message' => 'Usuario registrado exitosamente',
                'user' => [
                    'id_usuario' => $usuario->id_usuario,
                    'nombre' => $usuario->nombre,
                    'apellido' => $usuario->apellido,
                    'email' => $usuario->email,
                    'tipo_usuario' => $usuario->tipo_usuario,
                    'activo' => $usuario->activo,
                    'fecha_registro' => $usuario->fecha_registro,
                ],
                'roles' => $roleData
            ], 201);

        } catch (\Throwable $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Error al crear usuario',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/auth/logout",
     *     tags={"Auth"},
     *     summary="Cerrar sesión",
     *     description="Invalidar el token JWT actual",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Logout exitoso",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Logout exitoso")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Token inválido",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Token inválido")
     *         )
     *     )
     * )
     */
    public function logout(): JsonResponse
    {
        JWTAuth::invalidate(JWTAuth::getToken());

        return response()->json([
            'success' => true,
            'message' => 'Logout exitoso'
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/auth/me",
     *     tags={"Auth"},
     *     summary="Obtener información del usuario autenticado",
     *     description="Obtener los datos del usuario actual",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Información del usuario",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="user", type="object",
     *                 @OA\Property(property="id_usuario", type="integer", example=1),
     *                 @OA\Property(property="nombre", type="string", example="Juan"),
     *                 @OA\Property(property="apellido", type="string", example="Pérez"),
     *                 @OA\Property(property="email", type="string", example="juan@edificio.com"),
     *                 @OA\Property(property="tipo_usuario", type="string", example="Residente"),
     *                 @OA\Property(property="telefono", type="string", example="1234567890"),
     *                 @OA\Property(property="activo", type="boolean", example=true)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="No autenticado",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="No autenticado")
     *         )
     *     )
     * )
     */
    public function me(): JsonResponse
    {
        $usuario = auth('api')->user();

        return response()->json([
            'success' => true,
            'user' => [
                'id_usuario' => $usuario->id_usuario,
                'nombre' => $usuario->nombre,
                'apellido' => $usuario->apellido,
                'email' => $usuario->email,
                'tipo_usuario' => $usuario->tipo_usuario,
                'telefono' => $usuario->telefono,
                'activo' => $usuario->activo,
                'fecha_registro' => $usuario->fecha_registro
            ]
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/auth/refresh",
     *     tags={"Auth"},
     *     summary="Renovar token JWT",
     *     description="Obtener un nuevo token JWT",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Token renovado exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="token", type="string", example="eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."),
     *             @OA\Property(property="token_type", type="string", example="bearer"),
     *             @OA\Property(property="expires_in", type="integer", example=3600)
     *         )
     *     )
     * )
     */
    public function refresh(): JsonResponse
    {
        $token = JWTAuth::getToken();
        $newToken = JWTAuth::refresh($token);

        return response()->json([
            'success' => true,
            'token' => $newToken,
            'token_type' => 'bearer',
            'expires_in' => 3600 // 1 hora
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/auth/verify-code",
     *     tags={"Auth"},
     *     summary="Verificar código de acceso",
     *     description="Verificar el código de 6 dígitos enviado por correo y obtener token JWT",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","code"},
     *             @OA\Property(property="email", type="string", format="email", example="admin@edificio.com"),
     *             @OA\Property(property="code", type="string", example="123456", description="Código de 6 dígitos recibido por correo")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Código verificado correctamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Acceso autorizado"),
     *             @OA\Property(property="token", type="string", example="eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."),
     *             @OA\Property(property="token_type", type="string", example="bearer"),
     *             @OA\Property(property="expires_in", type="integer", example=3600),
     *             @OA\Property(property="user", type="object",
     *                 @OA\Property(property="id_usuario", type="integer", example=1),
     *                 @OA\Property(property="nombre", type="string", example="Juan"),
     *                 @OA\Property(property="apellido", type="string", example="Pérez"),
     *                 @OA\Property(property="email", type="string", example="admin@edificio.com"),
     *                 @OA\Property(property="tipo_usuario", type="string", example="Administrador")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Código inválido o expirado",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Código inválido o expirado")
     *         )
     *     )
     * )
     */
    public function verifyCode(Request $request): JsonResponse
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'email' => 'required|email',
            'code' => 'required|string|size:6'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $validator->errors()
            ], 422);
        }

        $email = $request->input('email');
        $inputCode = $request->input('code');

        // Buscar usuario por email
        $usuario = Usuario::where('email', $email)->first();
        
        if (!$usuario) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado'
            ], 400);
        }

        // Validación de seguridad: si código_verificacion es null, rechazar inmediatamente
        if (is_null($usuario->codigo_verificacion)) {
            return response()->json([
                'success' => false,
                'message' => 'No hay código de verificación pendiente. Inicia sesión nuevamente.'
            ], 400);
        }

        // Verificar si el código expiró (más de 10 minutos)
        if ($usuario->codigo_expira_en && now()->isAfter($usuario->codigo_expira_en)) {
            // Código expirado - limpiar campos automáticamente
            $usuario->update([
                'codigo_verificacion' => null,
                'codigo_expira_en' => null
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'El código ha expirado. Inicia sesión nuevamente.'
            ], 400);
        }

        // Verificar si el código coincide
        if ($usuario->codigo_verificacion !== $inputCode) {
            return response()->json([
                'success' => false,
                'message' => 'Código incorrecto. Intenta nuevamente.',
                'intentos_permitidos' => 'ilimitados'
            ], 400);
        }

        // Código correcto - limpiar campos de verificación (uso completado)
        $usuario->update([
            'codigo_verificacion' => null,
            'codigo_expira_en' => null
        ]);

        // Generar token JWT
        $token = JWTAuth::fromUser($usuario);

        Log::info('auth.login.success', ['id_usuario' => $usuario->id_usuario, 'email' => $usuario->email]);

        return response()->json([
            'success' => true,
            'message' => 'Acceso autorizado',
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => 3600, // 1 hora,
            'usuario' => [
                'id_usuario' => $usuario->id_usuario,
                'nombre' => $usuario->nombre,
                'apellido' => $usuario->apellido,
                'email' => $usuario->email,
                'tipo_usuario' => $usuario->tipo_usuario,
                'activo' => $usuario->activo
            ]
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/auth/forgot-password",
     *     tags={"Auth"},
     *     summary="Solicitar recuperación de contraseña",
     *     description="Envía un código de 6 dígitos al email del usuario para recuperar contraseña",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email"},
     *             @OA\Property(property="email", type="string", format="email", example="usuario@ejemplo.com")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Código enviado exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Código de recuperación enviado al correo")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Usuario no encontrado",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="El email no está registrado en el sistema")
     *         )
     *     )
     * )
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $usuario = Usuario::where('email', $request->email)->first();
        
        if (!$usuario) {
            return response()->json([
                'success' => false,
                'message' => 'El email no está registrado en el sistema'
            ], 404);
        }

        // Generar código de 6 dígitos
        $codigo = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        
        // Guardar código y tiempo de expiración (10 minutos)
        $usuario->update([
            'codigo_recuperacion' => $codigo,
            'codigo_recuperacion_expira_en' => now()->addMinutes(10)
        ]);

        // Enviar email
        try {
            Mail::to($usuario->email)->send(new PasswordResetCodeMail($codigo));
        } catch (\Exception $e) {
            Log::error('Error enviando email de recuperación', [
                'usuario_id' => $usuario->id_usuario,
                'email' => $usuario->email,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al enviar el email. Intenta nuevamente.'
            ], 500);
        }

        Log::info('Código de recuperación enviado', [
            'usuario_id' => $usuario->id_usuario,
            'email' => $usuario->email
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Código de recuperación enviado al correo. El código expira en 10 minutos.'
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/auth/reset-password",
     *     tags={"Auth"},
     *     summary="Verificar código y cambiar contraseña",
     *     description="Verifica el código de recuperación y cambia la contraseña",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email", "codigo", "nueva_password", "confirmar_password"},
     *             @OA\Property(property="email", type="string", format="email", example="usuario@ejemplo.com"),
     *             @OA\Property(property="codigo", type="string", example="123456"),
     *             @OA\Property(property="nueva_password", type="string", format="password", example="nuevaPassword123"),
     *             @OA\Property(property="confirmar_password", type="string", format="password", example="nuevaPassword123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Contraseña cambiada exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Contraseña cambiada exitosamente")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Error de validación",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Las contraseñas no coinciden. Verifica e intenta nuevamente.")
     *         )
     *     )
     * )
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'codigo' => 'required|string|size:6',
            'nueva_password' => 'required|string|min:8',
            'confirmar_password' => 'required|string|min:8'
        ]);

        // Verificar que las contraseñas coincidan
        if ($request->nueva_password !== $request->confirmar_password) {
            return response()->json([
                'success' => false,
                'message' => 'Las contraseñas no coinciden. Verifica e intenta nuevamente.'
            ], 400);
        }

        $usuario = Usuario::where('email', $request->email)->first();

        if (!$usuario) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        // Verificar que existe código de recuperación
        if (is_null($usuario->codigo_recuperacion) || is_null($usuario->codigo_recuperacion_expira_en)) {
            return response()->json([
                'success' => false,
                'message' => 'No hay solicitud de recuperación activa. Solicita un nuevo código.'
            ], 400);
        }

        // Verificar si el código ha expirado
        if (now()->isAfter($usuario->codigo_recuperacion_expira_en)) {
            // Limpiar código expirado
            $usuario->update([
                'codigo_recuperacion' => null,
                'codigo_recuperacion_expira_en' => null
            ]);

            return response()->json([
                'success' => false,
                'message' => 'El código ha expirado. Solicita un nuevo código de recuperación.'
            ], 400);
        }

        // Verificar código
        if ($usuario->codigo_recuperacion !== $request->codigo) {
            return response()->json([
                'success' => false,
                'message' => 'Código incorrecto. Verifica e intenta nuevamente.'
            ], 400);
        }

        // Código correcto - cambiar contraseña y limpiar campos
        $usuario->update([
            'password_hash' => Hash::make($request->nueva_password),
            'codigo_recuperacion' => null,
            'codigo_recuperacion_expira_en' => null
        ]);

        Log::info('Contraseña recuperada exitosamente', [
            'usuario_id' => $usuario->id_usuario,
            'email' => $usuario->email
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Contraseña cambiada exitosamente. Ya puedes iniciar sesión con tu nueva contraseña.'
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/auth/unlock-user",
     *     tags={"Auth"},
     *     summary="Desbloquear usuario (Solo Administradores)",
     *     description="Resetea los intentos fallidos de un usuario bloqueado. Requiere rol de Administrador.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email"},
     *             @OA\Property(property="email", type="string", format="email", example="usuario@ejemplo.com")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Usuario desbloqueado exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Usuario desbloqueado exitosamente")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Usuario no encontrado",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Usuario no encontrado")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Sin permisos de administrador",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="No tienes permisos de administrador")
     *         )
     *     )
     * )
     */
    public function unlockUser(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $usuario = Usuario::where('email', $request->email)->first();

        if (!$usuario) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        // Resetear intentos fallidos
        $intentosAnteriores = $usuario->intentos_fallidos;
        $usuario->update(['intentos_fallidos' => 0]);

        $adminUser = JWTAuth::parseToken()->authenticate();
        
        Log::info('Usuario desbloqueado por administrador', [
            'admin_id' => $adminUser->id_usuario,
            'admin_email' => $adminUser->email,
            'usuario_desbloqueado_id' => $usuario->id_usuario,
            'usuario_desbloqueado_email' => $usuario->email,
            'intentos_anteriores' => $intentosAnteriores
        ]);

        return response()->json([
            'success' => true,
            'message' => "Usuario {$usuario->email} desbloqueado exitosamente. Los intentos fallidos se han reseteado de {$intentosAnteriores} a 0.",
            'usuario' => [
                'email' => $usuario->email,
                'nombre' => $usuario->nombre,
                'apellido' => $usuario->apellido,
                'intentos_anteriores' => $intentosAnteriores,
                'intentos_actuales' => 0
            ]
        ]);
    }

    /**
     * Método temporal para demo - desbloquear usuario sin autenticación
     */
    public function unlockUserDemo(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $usuario = Usuario::where('email', $request->email)->first();

        if (!$usuario) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        // Resetear intentos fallidos
        $intentosAnteriores = $usuario->intentos_fallidos;
        $usuario->update(['intentos_fallidos' => 0]);

        Log::info('Usuario desbloqueado via demo endpoint', [
            'usuario_desbloqueado_id' => $usuario->id_usuario,
            'usuario_desbloqueado_email' => $usuario->email,
            'intentos_anteriores' => $intentosAnteriores
        ]);

        return response()->json([
            'success' => true,
            'message' => "✅ Usuario {$usuario->email} desbloqueado exitosamente via DEMO endpoint. Los intentos fallidos se han reseteado de {$intentosAnteriores} a 0.",
            'usuario' => [
                'email' => $usuario->email,
                'nombre' => $usuario->nombre,
                'apellido' => $usuario->apellido,
                'intentos_anteriores' => $intentosAnteriores,
                'intentos_actuales' => 0
            ]
        ]);
    }
}
