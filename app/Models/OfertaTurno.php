<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfertaTurno extends Model
{
    protected $table = 'Oferta_Turno';

    protected $primaryKey = 'id_oferta_turno';

    public $timestamps = false;

    protected $fillable = ['id_oferta', 'id_turno'];

    public function ofertaSalaComputo(): BelongsTo
    {
        return $this->belongsTo(OfertaSalaComputo::class, 'id_oferta', 'id_oferta');
    }

    public function turno(): BelongsTo
    {
        return $this->belongsTo(Turno::class, 'id_turno', 'id_turno');
    }

    public function designaciones(): HasMany
    {
        return $this->hasMany(Designacion::class, 'id_oferta_turno', 'id_oferta_turno');
    }
}
