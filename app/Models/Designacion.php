<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Designacion extends Model
{
    protected $table = 'Designacion';

    protected $primaryKey = 'id_designacion';

    public $timestamps = false;

    protected $fillable = [
        'id_postulacion', 'id_oferta_turno', 'fecha_inicio', 'fecha_fin', 'eliminado',
        'fecha_eliminacion', 'justificacion_eliminacion', 'id_usuario_designacion', 'id_usuario_eliminacion',
    ];

    protected function casts(): array
    {
        return ['fecha_inicio' => 'date', 'fecha_fin' => 'date', 'eliminado' => 'boolean', 'fecha_eliminacion' => 'datetime'];
    }

    public function postulacion(): BelongsTo
    {
        return $this->belongsTo(Postulacion::class, 'id_postulacion', 'id_postulacion');
    }

    public function ofertaTurno(): BelongsTo
    {
        return $this->belongsTo(OfertaTurno::class, 'id_oferta_turno', 'id_oferta_turno');
    }

    public function usuarioDesignacion(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario_designacion', 'id_usuario');
    }
}
