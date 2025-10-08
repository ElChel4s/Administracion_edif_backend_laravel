<?php

namespace App\Modules\Finanzas\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Factura extends Model
{
    use HasFactory;

    protected $table = 'facturas';
    protected $primaryKey = 'id_factura';

    protected $fillable = [
        'id_usuario',
        'fecha_emision',
        'fecha_vencimiento',
        'monto_total',
        'estado',
        'numero_factura'
    ];

    protected $casts = [
        'fecha_emision' => 'date',
        'fecha_vencimiento' => 'date',
        'monto_total' => 'decimal:2'
    ];

    public function detalles()
    {
        return $this->hasMany(DetalleFactura::class, 'id_factura', 'id_factura');
    }

    public function usuario()
    {
        return $this->belongsTo(\App\Modules\Auth\Models\Usuario::class, 'id_usuario', 'id_usuario');
    }
}
