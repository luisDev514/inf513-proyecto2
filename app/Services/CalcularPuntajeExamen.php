<?php

namespace App\Services;

use App\Models\AsignacionEvaluador;
use App\Models\Evaluacion;
use App\Models\Postulacion;

class CalcularPuntajeExamen
{
    /** @return array{completo: bool, puntaje: ?float} */
    public function paraPostulacion(Postulacion $postulacion): array
    {
        $postulacion->loadMissing(['oferta.ofertaCatedra', 'oferta.ofertaSalaComputo.areas']);
        $oferta = $postulacion->oferta;
        if (! $oferta) {
            return ['completo' => false, 'puntaje' => null];
        }

        if ($oferta->ofertaCatedra !== null) {
            $asignaciones = AsignacionEvaluador::query()->where('id_oferta', $oferta->id_oferta)
                ->whereNull('id_area_oferta')->get();
            if ($asignaciones->count() !== 1) {
                return ['completo' => false, 'puntaje' => null];
            }
            $evaluacion = Evaluacion::query()->where('id_postulacion', $postulacion->id_postulacion)
                ->where('id_asignacion_evaluador', $asignaciones->first()->id_asignacion_evaluador)
                ->whereNotNull('calificacion')->first();

            return $evaluacion
                ? ['completo' => true, 'puntaje' => round((float) $evaluacion->calificacion * 0.6, 2)]
                : ['completo' => false, 'puntaje' => null];
        }

        $areas = $oferta->ofertaSalaComputo?->areas ?? collect();
        if ($areas->isEmpty()) {
            return ['completo' => false, 'puntaje' => null];
        }
        $asignaciones = AsignacionEvaluador::query()->where('id_oferta', $oferta->id_oferta)
            ->whereNotNull('id_area_oferta')->get()->keyBy('id_area_oferta');
        if ($areas->contains(fn ($area) => ! $asignaciones->has($area->id_area_oferta))) {
            return ['completo' => false, 'puntaje' => null];
        }

        $ids = $asignaciones->only($areas->pluck('id_area_oferta')->all())
            ->pluck('id_asignacion_evaluador');
        $evaluaciones = Evaluacion::query()->where('id_postulacion', $postulacion->id_postulacion)
            ->whereIn('id_asignacion_evaluador', $ids)->whereNotNull('calificacion')
            ->get()->keyBy('id_asignacion_evaluador');
        $ponderado = 0.0;
        foreach ($areas as $area) {
            $asignacion = $asignaciones->get($area->id_area_oferta);
            $evaluacion = $asignacion
                ? $evaluaciones->get($asignacion->id_asignacion_evaluador)
                : null;
            if (! $evaluacion || $evaluacion->calificacion === null) {
                return ['completo' => false, 'puntaje' => null];
            }

            $ponderado += (float) $evaluacion->calificacion * (float) $area->ponderacion / 100;
        }

        return ['completo' => true, 'puntaje' => round($ponderado * 0.6, 2)];
    }
}
