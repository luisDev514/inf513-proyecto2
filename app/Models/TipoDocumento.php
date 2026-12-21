<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoDocumento extends Model
{
    protected $table = 'Tipo_Documento';

    protected $primaryKey = 'id_tipo_documento';

    public $timestamps = false;

    protected $fillable = ['nombre', 'descripcion'];

    public function documentos(): HasMany
    {
        return $this->hasMany(DocumentoPostulacion::class, 'id_tipo_documento', 'id_tipo_documento');
    }
}
