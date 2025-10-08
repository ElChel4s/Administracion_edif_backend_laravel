<?php

namespace App\Modules\Finanzas\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransaccionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_usuario' => 'nullable|exists:usuarios,id_usuario',
            'monto' => 'required|numeric|min:0.01',
            'concepto' => 'required|string|max:255',
            'id_metodo_pago' => 'required|exists:metodos_pago,id_metodo',
            'tipo' => 'nullable|in:Ingreso,Egreso',
            'fecha_transaccion' => 'nullable|date',
            'referencia_externa' => 'nullable|string|max:255',
            'id_factura' => 'nullable|exists:facturas,id_factura'
        ];
    }

    public function messages(): array
    {
        return [
            'monto.min' => 'El monto debe ser mayor que cero.',
            'id_metodo_pago.required' => 'Debe especificar un método de pago válido.'
        ];
    }
}
