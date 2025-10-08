<?php

namespace App\Modules\Propiedades\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DepartamentoRequest extends FormRequest
{
    public function authorize()
    {
        // Authorization will be enforced via middleware (admin)
        return true;
    }

    public function rules()
    {
        return [
            'numero' => 'required|string|max:50',
            'piso' => 'nullable|string|max:50',
            'id_propietario' => 'nullable|integer|exists:usuarios,id_usuario'
        ];
    }
}
