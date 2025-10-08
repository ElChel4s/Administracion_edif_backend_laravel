<?php

namespace App\Modules\Propiedades\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Propiedades\Models\Contrato;
use App\Modules\Propiedades\Requests\ContratoStoreRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ContratoController extends Controller
{
    public function index(Request $request)
    {
        $query = Contrato::query();
        if ($request->has('id_departamento')) {
            $query->where('id_departamento', $request->id_departamento);
        }
        return response()->json($query->paginate(20));
    }

    /**
     * @OA\Get(
     *     path="/api/v1/propiedades/contratos",
     *     tags={"Propiedades"},
     *     summary="Listar contratos",
     *     @OA\Parameter(name="id_departamento", in="query", @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Lista de contratos")
     * )
     */

    public function store(ContratoStoreRequest $request)
    {
        $data = $request->validated();
        // Check overlapping contracts for the same departamento
        // Consider: fecha_fin nullable -> open-ended contract
        $query = Contrato::where('id_departamento', $data['id_departamento'])
            ->where(function ($q) use ($data) {
                // existing.fecha_fin is null (open) OR existing.fecha_fin >= new.fecha_inicio
                $q->whereNull('fecha_fin')
                  ->orWhere('fecha_fin', '>=', $data['fecha_inicio']);
            })
            ->where(function ($q) use ($data) {
                // existing.fecha_inicio <= new.fecha_fin (or new.fecha_fin null means open)
                if (!empty($data['fecha_fin'])) {
                    $q->where('fecha_inicio', '<=', $data['fecha_fin']);
                } else {
                    // new is open-ended: any existing with fecha_fin null or any that start before now are overlapping
                    $q->where(function ($q2) {
                        $q2->whereNull('fecha_fin')
                           ->orWhere('fecha_inicio', '<=', now());
                    });
                }
            });

        $overlap = $query->exists();

        if ($overlap) {
            return response()->json([
                'success' => false,
                'message' => 'Existe un contrato solapado para este departamento en las fechas indicadas'
            ], 422);
        }

        $contrato = Contrato::create($data);
        Log::info('contrato.created', ['id_contrato' => $contrato->id_contrato]);
        return response()->json($contrato, 201);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/propiedades/contratos",
     *     tags={"Propiedades"},
     *     summary="Crear contrato",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"id_departamento","id_usuario","fecha_inicio"},
     *         @OA\Property(property="id_departamento", type="integer"),
     *         @OA\Property(property="id_usuario", type="integer"),
     *         @OA\Property(property="fecha_inicio", type="string", format="date"),
     *         @OA\Property(property="fecha_fin", type="string", format="date"),
     *         @OA\Property(property="tipo", type="string")
     *     )),
     *     @OA\Response(response=201, description="Contrato creado"),
     *     @OA\Response(response=422, description="Solapamiento o error de validación")
     * )
     */
}
