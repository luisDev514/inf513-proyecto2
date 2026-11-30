<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Turno extends Model
{
    protected $table = 'Turno';

    protected $primaryKey = 'id_turno';

    public $timestamps = false;

    protected $fillable = ['id_horario', 'id_aula'];

    public function horario(): BelongsTo
    {
        return $this->belongsTo(Horario::class, 'id_horario', 'id_horario');
    }

    public function aula(): BelongsTo
    {
        return $this->belongsTo(Aula::class, 'id_aula', 'id_aula');
    }

    public function ofertaTurnos(): HasMany
    {
        return $this->hasMany(OfertaTurno::class, 'id_turno', 'id_turno');
    }
}
