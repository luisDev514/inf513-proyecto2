<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogActividad extends Model
{
    protected $table = 'Log_Actividad';

    protected $primaryKey = 'id_actividad';

    public $timestamps = false;

    protected $fillable = [
        'id_usuario',
        'ruta_base',
        'modelo',
        'operacion',
        'id_registro_afectado',
        'fecha_hora',
        'resultado',
        'direccion_ip',
    ];

    protected function casts(): array
    {
        return ['fecha_hora' => 'datetime'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario', 'id_usuario');
    }

    public function pagina(): BelongsTo
    {
        return $this->belongsTo(Pagina::class, 'ruta_base', 'ruta_base');
    }
}
