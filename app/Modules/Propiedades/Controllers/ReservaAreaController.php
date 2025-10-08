<?php

namespace App\Modules\Propiedades\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Propiedades\Models\AreaComun;
use App\Modules\Propiedades\Models\ReservaArea;
use App\Modules\Propiedades\Requests\ReservaStoreRequest;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ReservaAreaController extends Controller
{
    public function areas()
    {
        return response()->json(AreaComun::where('activo', true)->get());
    }

    public function index(Request $request)
    {
        $query = ReservaArea::query();
        if ($request->has('id_usuario')) {
            $query->where('id_usuario', $request->id_usuario);
        }
        return response()->json($query->paginate(20));
    }

    /**
     * @OA\Get(
    *     path="/api/v1/propiedades/areas",
    *     tags={"Propiedades"},
    *     summary="Listar áreas comunes",
    *     @OA\Response(response=200, description="Lista de áreas comunes")
    * )
    */

    /**
     * @OA\Post(
     *     path="/api/v1/propiedades/reservas",
     *     tags={"Propiedades"},
     *     summary="Crear reserva de área común",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id_area","id_usuario","desde","hasta"},
     *             @OA\Property(property="id_area", type="integer"),
     *             @OA\Property(property="id_usuario", type="integer"),
     *             @OA\Property(property="desde", type="string", format="date-time"),
     *             @OA\Property(property="hasta", type="string", format="date-time")
     *         )
     *     ),
     *     @OA\Response(response=201, description="Reserva creada"),
     *     @OA\Response(response=422, description="Error de validación"),
     *     @OA\Response(response=401, description="No autenticado")
     * )
     */
    public function store(ReservaStoreRequest $request)
    {
        $data = $request->validated();

        // use authenticated user
        $usuario = auth('api')->user();
        if (!$usuario) {
            return response()->json(['success' => false, 'message' => 'No autenticado'], 401);
        }

        // Overlap check
        $overlap = ReservaArea::where('id_area', $data['id_area'])
            ->where('desde', '<', $data['hasta'])
            ->where('hasta', '>', $data['desde'])
            ->exists();

        if ($overlap) {
            return response()->json([
                'success' => false,
                'message' => 'La franja horaria solicitada se solapa con otra reserva'
            ], 422);
        }

        $data['id_usuario'] = $usuario->id_usuario;

        $reserva = ReservaArea::create($data);

        return response()->json([
            'success' => true,
            'reserva' => $reserva
        ], 201);
    }
}
