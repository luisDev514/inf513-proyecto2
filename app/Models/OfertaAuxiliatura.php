<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OfertaAuxiliatura extends Model
{
    protected $table = 'Oferta_auxiliatura';

    protected $primaryKey = 'id_oferta';

    public $timestamps = false;

    protected $fillable = [
        'id_convocatoria',
        'cantidad_plazas',
    ];

    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(Convocatoria::class, 'id_convocatoria', 'id_convocatoria');
    }

    public function ofertaCatedra(): HasOne
    {
        return $this->hasOne(OfertaCatedra::class, 'id_oferta', 'id_oferta');
    }

    public function ofertaSalaComputo(): HasOne
    {
        return $this->hasOne(OfertaSalaComputo::class, 'id_oferta', 'id_oferta');
    }

    public function postulaciones(): HasMany
    {
        return $this->hasMany(Postulacion::class, 'id_oferta', 'id_oferta');
    }

}
