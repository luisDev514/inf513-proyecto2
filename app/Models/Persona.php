<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Persona extends Model
{
    protected $table = 'Persona';

    protected $primaryKey = 'id_persona';

    public $timestamps = false;

    protected $fillable = [
        'numero_documento',
        'nombres',
        'apellidos',
        'correo',
        'telefono',
    ];

    public function postulante(): HasOne
    {
        return $this->hasOne(Postulante::class, 'id_persona', 'id_persona');
    }

    public function docente(): HasOne
    {
        return $this->hasOne(Docente::class, 'id_persona', 'id_persona');
    }

    public function usuario(): HasOne
    {
        return $this->hasOne(User::class, 'id_persona', 'id_persona');
    }
}
