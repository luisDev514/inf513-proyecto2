<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfertaCatedra extends Model
{
    protected $table = 'Oferta_Catedra';

    protected $primaryKey = 'id_oferta';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'id_oferta',
        'id_materia',
    ];

    public function materia(): BelongsTo
    {
        return $this->belongsTo(Materia::class, 'id_materia', 'id_materia');
    }
}
