<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Designacion extends Model
{
    protected $table = 'Designacion';

    protected $primaryKey = 'id_designacion';

    public $timestamps = false;

    public function ofertaTurno(): BelongsTo
    {
        return $this->belongsTo(OfertaTurno::class, 'id_oferta_turno', 'id_oferta_turno');
    }
}
