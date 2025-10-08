<?php

namespace App\Modules\Propiedades\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AreaComun extends Model
{
    use HasFactory;

    protected $table = 'areas_comunes';
    protected $primaryKey = 'id_area';

    protected $fillable = ['nombre', 'descripcion', 'activo'];

    public function reservas()
    {
        return $this->hasMany(ReservaArea::class, 'id_area', 'id_area');
    }
}
