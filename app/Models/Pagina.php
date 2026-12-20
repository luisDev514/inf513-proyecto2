<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pagina extends Model
{
    protected $table = 'Pagina';

    protected $primaryKey = 'ruta_base';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = ['ruta_base', 'total_visitas'];

    public function actividades(): HasMany
    {
        return $this->hasMany(LogActividad::class, 'ruta_base', 'ruta_base');
    }
}
