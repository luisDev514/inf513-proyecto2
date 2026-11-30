<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditoriaCalificacion extends Model
{
    protected $table = 'Auditoria_Calificacion';

    protected $primaryKey = 'id_auditoria';

    public $timestamps = false;

    protected $fillable = [
        'id_evaluacion', 'valor_anterior', 'valor_nuevo', 'justificacion', 'fecha', 'id_usuario',
    ];

    protected function casts(): array
    {
        return ['valor_anterior' => 'decimal:2', 'valor_nuevo' => 'decimal:2', 'fecha' => 'datetime'];
    }

    public function evaluacion(): BelongsTo
    {
        return $this->belongsTo(Evaluacion::class, 'id_evaluacion', 'id_evaluacion');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario', 'id_usuario');
    }
}
