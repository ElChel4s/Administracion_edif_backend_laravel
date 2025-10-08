<?php

namespace App\Modules\Auth\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Modules\Propiedades\Models\Departamento;

class Visitante extends Model
{
    use HasFactory;

    protected $table = 'visitantes';
    protected $primaryKey = 'id_visitante';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id_usuario',
        'id_residente_visita',
        'id_departamento',
        // 'documento' removed: identification now stored in Usuario->ci when visitor is registered as a Usuario
        'motivo_visita',
        'fecha_entrada',
        'fecha_salida',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'fecha_entrada' => 'datetime',
        'fecha_salida' => 'datetime',
    ];

    /**
     * Relación con Usuario
     */
    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    /**
     * Relación con Residente visitado
     */
    public function residenteVisitado()
    {
        return $this->belongsTo(Residente::class, 'id_residente_visita', 'id_residente');
    }

    /**
     * Relación con Departamento (para visitas a área común o para saber a qué unidad se asocia la visita)
     */
    public function departamento()
    {
        // Refer to a central Departamento model; update namespace if the Propiedades module defines it elsewhere
        return $this->belongsTo(Departamento::class, 'id_departamento', 'id_departamento');
    }

    /**
     * Verificar si el visitante aún está en el edificio
     */
    public function estaEnEdificio(): bool
    {
        return is_null($this->fecha_salida);
    }

    /**
     * Marcar salida del visitante
     */
    public function marcarSalida()
    {
        $this->fecha_salida = now();
        $this->save();
    }
}
