<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function requisitos(): HasMany
    {
        return $this->hasMany(ConvocatoriaRequisito::class, 'id_convocatoria', 'id_convocatoria');
    }

    public function documentosPostulacion(): HasMany
    {
        return $this->hasMany(DocumentoPostulacion::class, 'id_convocatoria', 'id_convocatoria');
    }
}
