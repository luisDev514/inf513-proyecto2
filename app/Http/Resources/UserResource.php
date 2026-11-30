<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id_usuario,
            'nombre_usuario' => $this->nombre_usuario,
            'correo_acceso' => $this->correo_acceso,
            'estado' => $this->estado,
            'persona' => [
                'nombres' => $this->persona?->nombres,
                'apellidos' => $this->persona?->apellidos,
                'correo' => $this->persona?->correo,
            ],
            'rol' => $this->rol?->nombre,
        ];
    }
}
