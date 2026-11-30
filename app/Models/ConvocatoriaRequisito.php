<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConvocatoriaRequisito extends Model
{
    protected $table = 'Convocatoria_Requisito';

    protected $primaryKey = 'id_convocatoria_requisito';

    public $timestamps = false;

    protected $fillable = [
        'id_convocatoria',
        'id_requisito',
        'nombre',
        'descripcion',
        'tipo_aplicacion',
        'tipo_acreditacion',
    ];
}
