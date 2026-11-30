<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AsignacionEvaluador extends Model
{
    protected $table = 'Asignacion_Evaluador';

    protected $primaryKey = 'id_asignacion_evaluador';

    public $timestamps = false;

    protected $fillable = ['id_oferta', 'id_area_oferta', 'id_docente_titular', 'id_docente_suplente'];

    public function oferta(): BelongsTo
    {
        return $this->belongsTo(OfertaAuxiliatura::class, 'id_oferta', 'id_oferta');
    }

    public function areaOferta(): BelongsTo
    {
        return $this->belongsTo(AreaOferta::class, 'id_area_oferta', 'id_area_oferta');
    }

    public function titular(): BelongsTo
    {
        return $this->belongsTo(Docente::class, 'id_docente_titular', 'id_persona');
    }

    public function suplente(): BelongsTo
    {
        return $this->belongsTo(Docente::class, 'id_docente_suplente', 'id_persona');
    }

    public function evaluaciones(): HasMany
    {
        return $this->hasMany(Evaluacion::class, 'id_asignacion_evaluador', 'id_asignacion_evaluador');
    }
}
