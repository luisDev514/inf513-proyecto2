<?php

namespace App\Services;

use App\Models\LogActividad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RegistroActividad
{
    public function registrar(
        Request $request,
        string $operacion,
        string $resultado,
        ?string $modelo = null,
        ?int $idRegistro = null,
        ?string $rutaBase = null,
        ?int $idUsuario = null,
    ): void {
        try {
            LogActividad::query()->create([
                'id_usuario' => $idUsuario ?? $request->user()?->getAuthIdentifier(),
                'ruta_base' => $rutaBase,
                'modelo' => $modelo,
                'operacion' => $operacion,
                'id_registro_afectado' => $idRegistro,
                'fecha_hora' => now(),
                'resultado' => $resultado,
                'direccion_ip' => $request->ip(),
            ]);
        } catch (\Throwable $exception) {
            Log::warning('No se pudo registrar una actividad.', ['exception' => $exception::class]);
        }
    }
}
