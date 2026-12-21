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
        $ponderado = 0.0;
        foreach ($areas as $area) {
            $asignacion = AsignacionEvaluador::query()
                ->where('id_oferta', $oferta->id_oferta)
                ->where('id_area_oferta', $area->id_area_oferta)
                ->first();
            $evaluacion = $asignacion
                ? Evaluacion::query()
                    ->where('id_postulacion', $postulacion->id_postulacion)
                    ->where('id_asignacion_evaluador', $asignacion->id_asignacion_evaluador)
                    ->whereNotNull('calificacion')
                    ->first()
                : null;
            if (! $evaluacion || $evaluacion->calificacion === null) {
                return ['completo' => false, 'puntaje' => null];
            }

            $ponderado += (float) $evaluacion->calificacion * (float) $area->ponderacion / 100;
        }

        return ['completo' => true, 'puntaje' => round($ponderado * 0.6, 2)];
    }
}
