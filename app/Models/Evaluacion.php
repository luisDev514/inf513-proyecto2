<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evaluacion extends Model
{
    protected $table = 'Evaluacion';

    protected $primaryKey = 'id_evaluacion';

    public $timestamps = false;

    protected $fillable = [
        'id_postulacion', 'id_asignacion_evaluador', 'fecha_programada', 'fecha_realizacion',
        'calificacion', 'evidencia_examen', 'estado', 'id_docente_calificador', 'id_usuario_registro',
    ];

    protected function casts(): array
    {
        return ['fecha_programada' => 'datetime', 'fecha_realizacion' => 'datetime', 'calificacion' => 'decimal:2'];
    }

    public function postulacion(): BelongsTo
    {
        return $this->belongsTo(Postulacion::class, 'id_postulacion', 'id_postulacion');
    }

    public function asignacion(): BelongsTo
    {
        return $this->belongsTo(AsignacionEvaluador::class, 'id_asignacion_evaluador', 'id_asignacion_evaluador');
    }
}
