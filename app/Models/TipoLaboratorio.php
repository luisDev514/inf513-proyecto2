<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoLaboratorio extends Model
{
    protected $table = 'Tipo_Laboratorio';

    protected $primaryKey = 'id_tipo_laboratorio';

    public $timestamps = false;

    protected $fillable = ['nombre'];
}
