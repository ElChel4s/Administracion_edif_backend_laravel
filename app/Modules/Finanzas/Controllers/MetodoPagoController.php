<?php

namespace App\Modules\Finanzas\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finanzas\Models\MetodoPago;
use App\Modules\Finanzas\Requests\MetodoPagoRequest;
use Illuminate\Http\Request;

class MetodoPagoController extends Controller
{
    public function index()
    {
        return response()->json(MetodoPago::all());
    }

    public function store(MetodoPagoRequest $request)
    {
        $m = MetodoPago::create($request->validated());
        return response()->json($m, 201);
    }

    public function update(MetodoPagoRequest $request, $id)
    {
        $m = MetodoPago::findOrFail($id);
        $m->update($request->validated());
        return response()->json($m);
    }

    public function destroy($id)
    {
        $m = MetodoPago::findOrFail($id);
        $m->delete();
        return response()->json(['success' => true]);
    }
}
