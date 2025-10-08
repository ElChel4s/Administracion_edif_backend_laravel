<?php

namespace App\Modules\Finanzas\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finanzas\Models\Factura;
use App\Modules\Finanzas\Models\DetalleFactura;
use App\Modules\Finanzas\Models\Transaccion;
use App\Modules\Finanzas\Requests\FacturaStoreRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FacturaController extends Controller
{
    public function index(Request $request)
    {
        $q = Factura::with('detalles');
        if ($request->has('estado')) {
            $q->where('estado', $request->input('estado'));
        }
        return response()->json($q->orderBy('fecha_emision','desc')->get());
    }

    public function store(FacturaStoreRequest $request)
    {
        $data = $request->validated();

        return DB::transaction(function () use ($data) {
            $items = $data['items'] ?? [];
            unset($data['items']);

            // compute total
            $monto_total = 0;
            foreach ($items as $it) {
                $cantidad = $it['cantidad'] ?? 1;
                $subtotal = $cantidad * $it['precio_unitario'];
                $monto_total += $subtotal;
            }

            $data['monto_total'] = $monto_total;
            $data['fecha_emision'] = $data['fecha_emision'] ?? now();
            // generate numero_factura if not provided
            if (empty($data['numero_factura'])) {
                $prefix = 'F-' . date('Ymd');
                $last = Factura::where('numero_factura', 'like', $prefix . '%')->orderBy('id_factura', 'desc')->first();
                $next = $last ? ((int)substr($last->numero_factura, strlen($prefix)) + 1) : 1;
                $data['numero_factura'] = $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);
            }
            $factura = Factura::create($data);

            foreach ($items as $it) {
                DetalleFactura::create([
                    'id_factura' => $factura->id_factura,
                    'descripcion_servicio' => $it['descripcion_servicio'],
                    'cantidad' => $it['cantidad'] ?? 1,
                    'precio_unitario' => $it['precio_unitario'],
                    'subtotal' => ($it['cantidad'] ?? 1) * $it['precio_unitario']
                ]);
            }

            return response()->json($factura->load('detalles'), 201);
        });
    }

    public function show($id)
    {
        $f = Factura::with('detalles')->findOrFail($id);
        return response()->json($f);
    }

    // pay factura: create transaccion and mark factura pagada if amount covers total
    public function pay(Request $request, $id)
    {
        $request->validate([
            'id_metodo' => 'required|integer|exists:metodos_pago,id_metodo',
            'monto' => 'required|numeric|min:0.01',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $factura = Factura::with('detalles')->findOrFail($id);
            $monto = $request->input('monto');
            // total factura
            $total = $factura->monto_total;

            // sum existing pagos (transacciones) for this factura
            $pagadoPrevio = Transaccion::where('id_factura', $factura->id_factura)->sum('monto');

            $saldoPendiente = max(0, $total - $pagadoPrevio);

            if ($monto > $saldoPendiente) {
                // allow overpayment but warn (we'll accept and record)
            }

            $trans = Transaccion::create([
                'id_usuario' => auth('api')->id() ?? null,
                'id_metodo_pago' => $request->input('id_metodo'),
                'id_factura' => $factura->id_factura,
                'monto' => $monto,
                'referencia_externa' => $request->input('referencia'),
                'fecha_transaccion' => now(),
                'concepto' => 'Pago factura ' . $factura->numero_factura,
                'tipo' => 'Ingreso',
                'estado' => 'Pagado'
            ]);

            $pagadoTotal = $pagadoPrevio + $monto;

            if ($pagadoTotal >= $total) {
                $factura->estado = 'pagada';
            } elseif ($pagadoTotal > 0) {
                $factura->estado = 'parcial';
            }
            $factura->save();

            return response()->json([
                'transaccion' => $trans,
                'factura' => $factura,
                'saldo_pendiente' => max(0, $total - $pagadoTotal)
            ]);
        });
    }
}
