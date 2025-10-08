<?php

namespace App\Modules\Finanzas\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MetodoPago extends Model
{
    use HasFactory;

    protected $table = 'metodos_pago';
    protected $primaryKey = 'id_metodo';

    protected $fillable = [
        'nombre',
        'descripcion'
    ];

    public function transacciones()
    {
        return $this->hasMany(Transaccion::class, 'id_metodo_pago', 'id_metodo');
    }
}
