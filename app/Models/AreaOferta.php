<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AreaOferta extends Model
{
    protected $table = 'Area_Oferta';

    protected $primaryKey = 'id_area_oferta';

    public $timestamps = false;

    protected $fillable = [
        'id_oferta',
        'id_area_conocimiento',
        'ponderacion',
    ];

    protected function casts(): array
    {
        return ['ponderacion' => 'decimal:2'];
    }

    public function areaConocimiento(): BelongsTo
    {
        return $this->belongsTo(AreaConocimiento::class, 'id_area_conocimiento', 'id_area_conocimiento');
    }
}
