<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Convocatoria extends Model
{
    protected $table = 'Convocatoria';

    protected $primaryKey = 'id_convocatoria';

    public $timestamps = false;

    protected $fillable = [
        'numero',
        'gestion',
        'estado',
        'fecha_apertura',
        'fecha_cierre',
        'fecha_inicio_evaluacion',
        'fecha_publicacion_resultados',
        'fecha_finalizacion',
        'max_postulaciones',
    ];
}
