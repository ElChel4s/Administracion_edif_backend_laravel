<?php

namespace App\Modules\Finanzas\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finanzas\Models\Transaccion;
use App\Modules\Finanzas\Requests\TransaccionRequest;
use Illuminate\Http\Request;

class TransaccionController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaccion::query();
        if ($request->has('factura_id')) {
            $query->where('id_factura', $request->input('factura_id'));
        }
        if ($request->has('metodo_id')) {
            $query->where('id_metodo_pago', $request->input('metodo_id'));
        }
        return response()->json($query->orderBy('fecha_transaccion')->get());
    }

    public function store(TransaccionRequest $request)
    {
        $t = Transaccion::create($request->validated());
        return response()->json($t, 201);
    }

    public function show($id)
    {
        $t = Transaccion::findOrFail($id);
        return response()->json($t);
    }
}
