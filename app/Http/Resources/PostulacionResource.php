<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostulacionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $oferta = $this->oferta;
        $especializacionCatedra = $oferta?->ofertaCatedra;
        $especializacionSala = $oferta?->ofertaSalaComputo;

        return [
            'id_postulacion' => $this->id_postulacion,
            'estado_habilitacion' => $this->estado_habilitacion,
            'fecha_habilitacion' => $this->fecha_habilitacion,
            'convocatoria' => [
                'id_convocatoria' => $oferta?->convocatoria?->id_convocatoria,
                'numero' => $oferta?->convocatoria?->numero,
                'gestion' => $oferta?->convocatoria?->gestion,
            ],
            'oferta' => [
                'id_oferta' => $oferta?->id_oferta,
                'cantidad_plazas' => $oferta?->cantidad_plazas,
                'tipo' => $especializacionCatedra !== null
                    ? 'Cátedra'
                    : ($especializacionSala !== null ? 'Sala de Cómputo' : null),
                'materia' => $especializacionCatedra?->materia?->nombre,
                'tipo_laboratorio' => $especializacionSala?->tipoLaboratorio?->nombre,
            ],
        ];
    }
}
