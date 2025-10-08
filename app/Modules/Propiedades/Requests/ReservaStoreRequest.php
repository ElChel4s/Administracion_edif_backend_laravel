<?php

namespace App\Modules\Propiedades\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReservaStoreRequest extends FormRequest
{
    public function authorize()
    {
        // user must be authenticated; JwtMiddleware ensures that
        return true;
    }

    public function rules()
    {
        return [
            'id_area' => 'required|exists:areas_comunes,id_area',
            'desde' => 'required|date',
            'hasta' => 'required|date|after:desde',
            'observaciones' => 'nullable|string|max:500'
        ];
    }
}
