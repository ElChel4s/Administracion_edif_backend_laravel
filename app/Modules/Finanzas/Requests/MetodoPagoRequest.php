<?php

namespace App\Modules\Finanzas\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MetodoPagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // authorization via middleware
    }

    public function rules(): array
    {
        return [
            'nombre' => 'required|string|max:50|unique:metodos_pago,nombre,' . $this->route('id'),
            'descripcion' => 'nullable|string|max:255'
        ];
    }
}
