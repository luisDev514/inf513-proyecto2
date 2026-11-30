<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReprogramacionEvaluacion extends Model
{
    protected $table = 'Reprogramacion_Evaluacion';

    protected $primaryKey = 'id_reprogramacion';

    public $timestamps = false;

    protected $fillable = [
        'id_evaluacion', 'fecha_anterior', 'fecha_nueva', 'motivo', 'fecha_registro', 'id_usuario',
    ];

    protected function casts(): array
    {
        return [
            'fecha_anterior' => 'datetime',
            'fecha_nueva' => 'datetime',
            'fecha_registro' => 'datetime',
        ];
    }

    public function evaluacion(): BelongsTo
    {
        return $this->belongsTo(Evaluacion::class, 'id_evaluacion', 'id_evaluacion');
    }
}
