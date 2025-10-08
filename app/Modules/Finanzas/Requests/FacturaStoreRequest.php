<?php

namespace App\Modules\Finanzas\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FacturaStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_usuario' => 'required|exists:usuarios,id_usuario',
            'fecha_vencimiento' => 'nullable|date|after_or_equal:today',
            'numero_factura' => 'nullable|string|max:50|unique:facturas,numero_factura,' . $this->route('id'),
            'items' => 'required|array|min:1',
            'items.*.descripcion_servicio' => 'required|string|max:255',
            'items.*.cantidad' => 'nullable|integer|min:1',
            'items.*.precio_unitario' => 'required|numeric|min:0'
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'La factura debe contener al menos un ítem.',
            'items.*.descripcion_servicio.required' => 'Cada ítem requiere una descripción.',
            'items.*.precio_unitario.required' => 'Cada ítem requiere un precio unitario válido.'
        ];
    }
}
