<?php

namespace App\Modules\Finanzas\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaccion extends Model
{
    use HasFactory;

    protected $table = 'transacciones';
    protected $primaryKey = 'id_transaccion';

    protected $fillable = [
        'id_usuario',
        'fecha_transaccion',
        'monto',
        'concepto',
        'id_metodo_pago',
        'tipo',
        'estado',
        'referencia_externa',
        'id_factura'
    ];

    protected $casts = [
        'fecha_transaccion' => 'datetime',
        'monto' => 'decimal:2'
    ];

    public function metodoPago()
    {
        return $this->belongsTo(MetodoPago::class, 'id_metodo_pago', 'id_metodo');
    }

    public function usuario()
    {
        return $this->belongsTo(\App\Modules\Auth\Models\Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function factura()
    {
        return $this->belongsTo(Factura::class, 'id_factura', 'id_factura');
    }
}
