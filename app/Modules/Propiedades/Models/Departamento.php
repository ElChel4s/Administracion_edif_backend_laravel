<?php

namespace App\Modules\Propiedades\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Departamento extends Model
{
    use HasFactory;

    protected $table = 'departamentos';
    protected $primaryKey = 'id_departamento';

    protected $fillable = [
        'numero', 'piso', 'bloque', 'metros2', 'descripcion', 'activo'
    ];

    public function contratos()
    {
        return $this->hasMany(Contrato::class, 'id_departamento', 'id_departamento');
    }

    public function visitantes()
    {
        return $this->hasMany(\App\Modules\Auth\Models\Visitante::class, 'id_departamento', 'id_departamento');
    }
}
