<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfertaSalaComputo extends Model
{
    protected $table = 'Oferta_Sala_Computo';

    protected $primaryKey = 'id_oferta';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'id_oferta',
        'id_tipo_laboratorio',
    ];

    public function tipoLaboratorio(): BelongsTo
    {
        return $this->belongsTo(TipoLaboratorio::class, 'id_tipo_laboratorio', 'id_tipo_laboratorio');
    }

    public function areas(): HasMany
    {
        return $this->hasMany(AreaOferta::class, 'id_oferta', 'id_oferta');
    }

    public function turnosOferta(): HasMany
    {
        return $this->hasMany(OfertaTurno::class, 'id_oferta', 'id_oferta');
    }
}
