<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Requisito extends Model
{
    protected $table = 'Requisito';

    protected $primaryKey = 'id_requisito';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'descripcion',
        'tipo_aplicacion',
        'tipo_acreditacion',
    ];
}
