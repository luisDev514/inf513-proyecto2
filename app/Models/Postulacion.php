<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Postulacion extends Model
{
    protected $table = 'Postulacion';

    protected $primaryKey = 'id_postulacion';

    public $timestamps = false;

    protected $fillable = [
        'id_postulante',
        'id_oferta',
        'id_usuario_revisor',
        'estado_habilitacion',
        'fecha_habilitacion',
        'observacion_habilitacion',
        'puntaje_meritos',
        'puntaje_examen',
        'puntaje_final',
    ];

    protected function casts(): array
    {
        return [
            'fecha_habilitacion' => 'datetime',
            'puntaje_meritos' => 'decimal:2',
            'puntaje_examen' => 'decimal:2',
            'puntaje_final' => 'decimal:2',
        ];
    }

    public function postulante(): BelongsTo
    {
        return $this->belongsTo(Postulante::class, 'id_postulante', 'id_persona');
    }

    public function oferta(): BelongsTo
    {
        return $this->belongsTo(OfertaAuxiliatura::class, 'id_oferta', 'id_oferta');
    }

    public function verificacionesRequisitos(): HasMany
    {
        return $this->hasMany(VerificacionRequisito::class, 'id_postulacion', 'id_postulacion');
    }

    public function evaluaciones(): HasMany
    {
        return $this->hasMany(Evaluacion::class, 'id_postulacion', 'id_postulacion');
    }

    public function designacion(): HasOne
    {
        return $this->hasOne(Designacion::class, 'id_postulacion', 'id_postulacion');
    }
}
