<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Aula extends Model
{
    protected $table = 'Aula';

    protected $primaryKey = 'id_aula';

    public $timestamps = false;

    protected $fillable = ['nombre'];

    public function turnos(): HasMany
    {
        return $this->hasMany(Turno::class, 'id_aula', 'id_aula');
    }
}
