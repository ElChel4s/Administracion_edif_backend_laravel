<?php

namespace App\Modules\Propiedades\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Propiedades\Models\Departamento;
use App\Modules\Propiedades\Requests\DepartamentoRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DepartamentoController extends Controller
{
    public function index(Request $request)
    {
        $query = Departamento::query();
        if ($request->has('activo')) {
            $query->where('activo', (bool)$request->activo);
        }
        return response()->json($query->paginate(20));
    }

    /**
     * @OA\Get(
     *     path="/api/v1/propiedades/departamentos",
     *     tags={"Propiedades"},
     *     summary="Listar departamentos",
     *     @OA\Response(response=200, description="Lista paginada de departamentos")
     * )
     */

    public function show($id)
    {
        $dep = Departamento::findOrFail($id);
        $dep->load('contratos');
        return response()->json($dep);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/propiedades/departamentos/{id}",
     *     tags={"Propiedades"},
     *     summary="Obtener departamento",
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Departamento encontrado"),
     *     @OA\Response(response=404, description="No encontrado")
     * )
     */

    public function store(DepartamentoRequest $request)
    {
        $data = $request->validated();
        $dep = Departamento::create($data);
        Log::info('departamento.created', ['id_departamento' => $dep->id_departamento]);
        return response()->json($dep, 201);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/propiedades/departamentos",
     *     tags={"Propiedades"},
     *     summary="Crear departamento",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"numero"},
     *         @OA\Property(property="numero", type="string"),
     *         @OA\Property(property="piso", type="string"),
     *         @OA\Property(property="bloque", type="string"),
     *         @OA\Property(property="metros2", type="number", format="float"),
     *         @OA\Property(property="descripcion", type="string")
     *     )),
     *     @OA\Response(response=201, description="Departamento creado")
     * )
     */

    public function update(Request $request, $id)
    {
        $dep = Departamento::findOrFail($id);
        $data = $request->only(['numero','piso','bloque','metros2','descripcion','activo']);
        $dep->update($data);
        Log::info('departamento.updated', ['id_departamento' => $dep->id_departamento]);
        return response()->json($dep);
    }

    /**
     * @OA\Put(
     *     path="/api/v1/propiedades/departamentos/{id}",
     *     tags={"Propiedades"},
     *     summary="Actualizar departamento",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(@OA\JsonContent(
     *         @OA\Property(property="numero", type="string"),
     *         @OA\Property(property="piso", type="string"),
     *         @OA\Property(property="bloque", type="string"),
     *         @OA\Property(property="metros2", type="number", format="float"),
     *         @OA\Property(property="descripcion", type="string"),
     *         @OA\Property(property="activo", type="boolean")
     *     )),
     *     @OA\Response(response=200, description="Departamento actualizado")
     * )
     */

    public function destroy($id)
    {
        $dep = Departamento::findOrFail($id);
        $dep->delete();
        return response()->json(['success' => true]);
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/propiedades/departamentos/{id}",
     *     tags={"Propiedades"},
     *     summary="Eliminar departamento",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Eliminado")
     * )
     */
}
