<?php

namespace App\Modules\Propiedades\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contrato extends Model
{
    use HasFactory;

    protected $table = 'contratos';
    protected $primaryKey = 'id_contrato';

    protected $fillable = [
        'id_departamento', 'id_usuario', 'fecha_inicio', 'fecha_fin', 'tipo', 'activo', 'observaciones'
    ];

    public function departamento()
    {
        return $this->belongsTo(Departamento::class, 'id_departamento', 'id_departamento');
    }

    public function usuario()
    {
        return $this->belongsTo(\App\Modules\Auth\Models\Usuario::class, 'id_usuario', 'id_usuario');
    }
}
