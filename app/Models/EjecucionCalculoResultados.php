<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EjecucionCalculoResultados extends Model
{
    protected $table = 'Ejecucion_Calculo_Resultados';

    protected $primaryKey = 'id_ejecucion';

    public $timestamps = false;

    protected $fillable = ['id_convocatoria', 'id_usuario', 'fecha_ejecucion', 'estado'];

    protected function casts(): array
    {
        return ['fecha_ejecucion' => 'datetime'];
    }
}
