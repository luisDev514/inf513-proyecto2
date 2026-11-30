<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class VerificacionRequisito extends Model
{
    protected $table = 'Verificacion_Requisito';

    protected $primaryKey = 'id_verificacion';

    public $timestamps = false;

    protected $fillable = [
        'id_postulacion',
        'id_convocatoria_requisito',
        'estado',
        'fecha_verificacion',
        'id_usuario_responsable',
        'observaciones',
    ];

    protected function casts(): array
    {
        return ['fecha_verificacion' => 'datetime'];
    }

    public function postulacion(): BelongsTo
    {
        return $this->belongsTo(Postulacion::class, 'id_postulacion', 'id_postulacion');
    }

    public function requisitoConvocatoria(): BelongsTo
    {
        return $this->belongsTo(
            ConvocatoriaRequisito::class,
            'id_convocatoria_requisito',
            'id_convocatoria_requisito',
        );
    }

    public function documentos(): BelongsToMany
    {
        return $this->belongsToMany(
            DocumentoPostulacion::class,
            'Verificacion_documento',
            'id_verificacion',
            'id_documento',
            'id_verificacion',
            'id_documento',
        );
    }
}
