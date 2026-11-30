<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DocumentoPostulacion extends Model
{
    protected $table = 'Documento_Postulacion';

    protected $primaryKey = 'id_documento';

    public $timestamps = false;

    protected $fillable = [
        'id_postulante',
        'id_convocatoria',
        'id_tipo_documento',
        'archivo',
        'fecha_carga',
    ];

    protected function casts(): array
    {
        return ['fecha_carga' => 'datetime'];
    }

    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(TipoDocumento::class, 'id_tipo_documento', 'id_tipo_documento');
    }

    public function postulante(): BelongsTo
    {
        return $this->belongsTo(Postulante::class, 'id_postulante', 'id_persona');
    }

    public function verificaciones(): BelongsToMany
    {
        return $this->belongsToMany(
            VerificacionRequisito::class,
            'Verificacion_documento',
            'id_documento',
            'id_verificacion',
            'id_documento',
            'id_verificacion',
        );
    }
}
