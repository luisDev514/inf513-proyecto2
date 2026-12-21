<?php

namespace App\Services;

use App\Models\Convocatoria;
use App\Models\EjecucionCalculoResultados;
use App\Models\OfertaAuxiliatura;
use App\Models\Postulacion;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

class ResultadosCu6Service
{
    public function __construct(private readonly CalcularPuntajeExamen $calculadorExamen) {}

    public function calcularOferta(int $idOferta, int $usuario): array
    {
        return DB::transaction(function () use ($idOferta, $usuario): array {
            $oferta = OfertaAuxiliatura::query()->lockForUpdate()->findOrFail($idOferta);
            $convocatoria = Convocatoria::query()->lockForUpdate()->findOrFail($oferta->id_convocatoria);
            abort_if(mb_strtolower((string) $convocatoria->estado) === 'finalizada', 409, 'El proceso finalizado no admite cambios en resultados.');
            $postulaciones = Postulacion::query()->where('id_oferta', $idOferta)
                ->where('estado_habilitacion', 'Habilitado')->lockForUpdate()->get();
            abort_if($postulaciones->isEmpty(), 409, 'La oferta no tiene postulaciones habilitadas.');

            $pendientes = [];
            $puntajes = [];
            foreach ($postulaciones as $postulacion) {
                $examen = $this->calculadorExamen->paraPostulacion($postulacion);
                if ($postulacion->puntaje_meritos === null || (float) $postulacion->puntaje_meritos < 0
                    || (float) $postulacion->puntaje_meritos > 40 || ! $examen['completo'] || $examen['puntaje'] === null) {
                    $pendientes[] = ['id_postulacion' => $postulacion->id_postulacion,
                        'meritos_pendientes' => $postulacion->puntaje_meritos === null,
                        'evaluaciones_pendientes' => ! $examen['completo']];

                    continue;
                }
                $puntajes[$postulacion->id_postulacion] = [
                    'puntaje_examen' => $examen['puntaje'],
                    'puntaje_final' => round((float) $postulacion->puntaje_meritos + $examen['puntaje'], 2),
                ];
            }
            if ($pendientes !== []) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Hay postulaciones habilitadas con resultados incompletos.',
                    'pendientes' => $pendientes,
                ], 409));
            }

            foreach ($postulaciones as $postulacion) {
                $postulacion->forceFill($puntajes[$postulacion->id_postulacion])->save();
            }
            $ejecucion = EjecucionCalculoResultados::query()->create([
                'id_convocatoria' => $convocatoria->id_convocatoria,
                'id_usuario' => $usuario,
                'fecha_ejecucion' => now(),
                'estado' => 'Completado',
            ]);

            return ['id_ejecucion' => $ejecucion->id_ejecucion, 'procesadas' => $postulaciones->count()];
        });
    }

    public function publicarConvocatoria(int $idConvocatoria): void
    {
        DB::transaction(function () use ($idConvocatoria): void {
            $convocatoria = Convocatoria::query()->lockForUpdate()->findOrFail($idConvocatoria);
            $ofertas = OfertaAuxiliatura::query()->where('id_convocatoria', $idConvocatoria)->get();
            abort_if($ofertas->isEmpty(), 409, 'La convocatoria no tiene ofertas.');
            $postulaciones = Postulacion::query()->whereIn('id_oferta', $ofertas->pluck('id_oferta'))
                ->where('estado_habilitacion', 'Habilitado')->get();
            abort_if($postulaciones->isEmpty(), 409, 'La convocatoria no tiene postulaciones habilitadas.');
            abort_if($postulaciones->contains(fn (Postulacion $postulacion): bool => $postulacion->puntaje_meritos === null
                || $postulacion->puntaje_examen === null || $postulacion->puntaje_final === null
                || round((float) $postulacion->puntaje_final, 2) !== round((float) $postulacion->puntaje_meritos + (float) $postulacion->puntaje_examen, 2)), 409,
                'No se publican resultados mientras existan evaluaciones o puntajes pendientes.');
            $convocatoria->forceFill(['fecha_publicacion_resultados' => now()])->save();
        });
    }

    /** @return array{completo: bool, postulaciones: array, ranking: array, empates: array, pendientes: array} */
    public function detalleOferta(int $idOferta): array
    {
        $postulaciones = Postulacion::query()->where('id_oferta', $idOferta)
            ->where('estado_habilitacion', 'Habilitado')
            ->with(['postulante.persona', 'designacion.ofertaTurno.turno.horario', 'designacion.ofertaTurno.turno.aula'])
            ->orderBy('id_postulacion')->get();
        $rows = $postulaciones->map(fn (Postulacion $postulacion): array => [
            'id_postulacion' => $postulacion->id_postulacion,
            'postulante' => trim(($postulacion->postulante?->persona?->nombres ?? '').' '.($postulacion->postulante?->persona?->apellidos ?? '')),
            'puntaje_meritos' => $postulacion->puntaje_meritos === null ? null : (float) $postulacion->puntaje_meritos,
            'puntaje_examen' => $postulacion->puntaje_examen === null ? null : (float) $postulacion->puntaje_examen,
            'evaluaciones' => DB::table('Evaluacion as e')
                ->join('Asignacion_Evaluador as ae', 'ae.id_asignacion_evaluador', '=', 'e.id_asignacion_evaluador')
                ->leftJoin('Area_Oferta as ao', 'ao.id_area_oferta', '=', 'ae.id_area_oferta')
                ->leftJoin('Area_conocimiento as ac', 'ac.id_area_conocimiento', '=', 'ao.id_area_conocimiento')
                ->where('e.id_postulacion', $postulacion->id_postulacion)
                ->where('ae.id_oferta', $postulacion->id_oferta)
                ->orderBy('e.id_evaluacion')
                ->get(['e.id_evaluacion', 'e.calificacion', 'ac.nombre as area'])
                ->map(fn (object $evaluacion): array => [
                    'area' => $evaluacion->area,
                    'calificacion' => $evaluacion->calificacion === null ? null : (float) $evaluacion->calificacion,
                ])->all(),
            'puntaje_final' => $postulacion->puntaje_final === null ? null : (float) $postulacion->puntaje_final,
            'designada' => $postulacion->designacion !== null && ! $postulacion->designacion->eliminado,
            'id_designacion' => $postulacion->designacion?->id_designacion,
        ]);
        $pendientes = $rows->filter(fn (array $row): bool => $row['puntaje_meritos'] === null || $row['puntaje_examen'] === null
            || $row['puntaje_final'] === null
            || round((float) $row['puntaje_final'], 2) !== round((float) $row['puntaje_meritos'] + (float) $row['puntaje_examen'], 2))
            ->values()->all();
        $completo = $rows->isNotEmpty() && $pendientes === [];
        $sorted = $completo ? $rows->sortByDesc('puntaje_final')->values() : collect();
        $ranking = [];
        $empates = [];
        if ($completo) {
            $index = 0;
            foreach ($sorted->groupBy(fn (array $row): string => number_format((float) $row['puntaje_final'], 2, '.', '')) as $score => $group) {
                $rank = $index + 1;
                foreach ($group as $row) {
                    $ranking[] = $row + ['puesto' => $rank];
                }
                if ($group->count() > 1) {
                    $empates[] = ['puntaje' => (float) $score, 'id_postulaciones' => $group->pluck('id_postulacion')->all()];
                }
                $index += $group->count();
            }
        }

        return ['completo' => $completo, 'postulaciones' => $rows->all(), 'ranking' => $ranking, 'empates' => $empates, 'pendientes' => $pendientes];
    }
}
