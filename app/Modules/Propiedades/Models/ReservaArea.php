<?php

namespace App\Modules\Propiedades\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReservaArea extends Model
{
    use HasFactory;

    protected $table = 'reservas_area';
    protected $primaryKey = 'id_reserva';
    // Estados posibles
    public const ESTADO_PENDIENTE = 'Pendiente';
    public const ESTADO_CONFIRMADA = 'Confirmada';
    public const ESTADO_CANCELADA = 'Cancelada';

    protected $fillable = ['id_area', 'id_usuario', 'desde', 'hasta', 'estado', 'observaciones'];

    protected $casts = [
        'desde' => 'datetime',
        'hasta' => 'datetime',
        'id_area' => 'integer',
        'id_usuario' => 'integer',
        'estado' => 'string',
        'observaciones' => 'string',
    ];

    public function area()
    {
        return $this->belongsTo(AreaComun::class, 'id_area', 'id_area');
    }

    public function usuario()
    {
        return $this->belongsTo(\App\Modules\Auth\Models\Usuario::class, 'id_usuario', 'id_usuario');
    }
}
