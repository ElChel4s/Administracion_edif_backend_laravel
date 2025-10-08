<?php

namespace App\Modules\Propiedades\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContratoStoreRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'id_departamento' => 'required|exists:departamentos,id_departamento',
            'id_usuario' => 'required|exists:usuarios,id_usuario',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio'
        ];
    }
}
