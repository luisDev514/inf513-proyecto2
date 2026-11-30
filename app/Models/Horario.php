<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Horario extends Model
{
    protected $table = 'Horario';

    protected $primaryKey = 'id_horario';

    public $timestamps = false;

    protected $fillable = ['hora_inicio', 'hora_fin'];

    public function turnos(): HasMany
    {
        return $this->hasMany(Turno::class, 'id_horario', 'id_horario');
    }
}
