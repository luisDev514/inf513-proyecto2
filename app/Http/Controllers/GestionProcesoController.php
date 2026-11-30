<?php

namespace App\Http\Controllers;

use App\Models\AuditoriaCalificacion;
use App\Models\Convocatoria;
use App\Models\Designacion;
use App\Models\Evaluacion;
use App\Models\OfertaAuxiliatura;
use App\Models\Postulacion;
use App\Models\ReprogramacionEvaluacion;
use App\Models\VerificacionRequisito;
use App\Services\CalcularPuntajeExamen;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class GestionProcesoController extends Controller
{
    public function permisos(Request $request)
    {
        $user = $request->user();

        return response()->json(['data' => [
            'proceso' => Gate::forUser($user)->allows('privilege', ['Proceso', 'Listar']),
            'auditoria' => Gate::forUser($user)->allows('privilege', ['Auditoria', 'Listar']),
            'modificar_calificacion' => Gate::forUser($user)->allows('privilege', ['Evaluaciones', 'Modificar']),
        ]]);
    }

    public function convocatorias(Request $request)
    {
        Gate::authorize('privilege', ['Proceso', 'Listar']);
        $rows = Convocatoria::query()->orderByDesc('id_convocatoria')->paginate(15);

        return response()->json($rows->through(fn (Convocatoria $c): array => $this->resumen($c)));
    }

    public function detalle(Request $request, int $convocatoria)
    {
        Gate::authorize('privilege', ['Proceso', 'Listar']);
        $record = Convocatoria::query()->findOrFail($convocatoria);
        $offers = OfertaAuxiliatura::query()->where('id_convocatoria', $record->id_convocatoria)
            ->with(['postulaciones' => fn (Builder $q) => $q->withCount('evaluaciones')])->get();

        return response()->json(['data' => [
            ...$this->resumen($record),
            'ofertas' => $offers->map(function (OfertaAuxiliatura $offer): array {
                $posts = $offer->postulaciones;
                $ids = $posts->pluck('id_postulacion');
                $count = $posts->count();
                $enabled = $posts->where('estado_habilitacion', 'Habilitado');
                $designations = Designacion::query()->whereIn('id_postulacion', $ids)
                    ->where(fn (Builder $q) => $q->whereNull('eliminado')->orWhere('eliminado', false))->count();

                return [
                    'id_oferta' => $offer->id_oferta,
                    'plazas' => (int) $offer->cantidad_plazas,
                    'postulaciones' => $count,
                    'meritos_registrados' => $enabled->whereNotNull('puntaje_meritos')->count(),
                    'evaluaciones_completas' => $enabled->filter(fn (Postulacion $p) => $p->puntaje_examen !== null)->count(),
                    'resultados_calculados' => $enabled->filter(fn (Postulacion $p) => $p->puntaje_final !== null)->count(),
                    'designaciones' => $designations,
                    'pendientes' => $this->pendientesOferta($count, $enabled->count(), $enabled->whereNull('puntaje_meritos')->count(), $enabled->whereNull('puntaje_examen')->count(), $enabled->whereNull('puntaje_final')->count(), (int) $offer->cantidad_plazas - $designations),
                ];
            })->values(),
        ]]);
    }

    public function auditorias(Request $request)
    {
        Gate::authorize('privilege', ['Auditoria', 'Listar']);
        $filters = $request->validate([
            'convocatoria' => ['nullable', 'integer', 'min:1'],
            'postulacion' => ['nullable', 'integer', 'min:1'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);
        $query = AuditoriaCalificacion::query()->with([
            'usuario', 'evaluacion.postulacion.postulante.persona', 'evaluacion.postulacion.oferta',
        ])->when($filters['convocatoria'] ?? null, fn (Builder $q, $id) => $q->whereHas('evaluacion.postulacion.oferta', fn (Builder $o) => $o->where('id_convocatoria', $id)))
            ->when($filters['postulacion'] ?? null, fn (Builder $q, $id) => $q->whereHas('evaluacion', fn (Builder $e) => $e->where('id_postulacion', $id)))
            ->when($filters['desde'] ?? null, fn (Builder $q, $date) => $q->whereDate('fecha', '>=', $date))
            ->when($filters['hasta'] ?? null, fn (Builder $q, $date) => $q->whereDate('fecha', '<=', $date))
            ->orderByDesc('fecha')->orderByDesc('id_auditoria');

        return response()->json($query->paginate(20)->through(fn (AuditoriaCalificacion $audit) => $this->auditoriaData($audit)));
    }

    public function auditoria(Request $request, int $auditoria)
    {
        Gate::authorize('privilege', ['Auditoria', 'Listar']);

        return response()->json(['data' => $this->auditoriaData(AuditoriaCalificacion::query()->with([
            'usuario', 'evaluacion.postulacion.postulante.persona', 'evaluacion.postulacion.oferta',
        ])->findOrFail($auditoria))]);
    }

    public function modificarCalificacion(Request $request, int $evaluacion, CalcularPuntajeExamen $calculator)
    {
        Gate::authorize('privilege', ['Evaluaciones', 'Modificar']);
        $data = $request->validate([
            'calificacion' => ['required', 'numeric', 'min:0', 'max:100'],
            'justificacion' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $audit = DB::transaction(function () use ($request, $evaluacion, $data, $calculator): AuditoriaCalificacion {
            $evaluation = Evaluacion::query()->lockForUpdate()->with('postulacion.oferta.convocatoria')->findOrFail($evaluacion);
            abort_if($evaluation->calificacion === null, 409, 'La evaluación aún no tiene una calificación que modificar.');
            $postulacion = Postulacion::query()->lockForUpdate()->findOrFail($evaluation->id_postulacion);
            $convocatoria = Convocatoria::query()->lockForUpdate()->findOrFail($postulacion->oferta?->id_convocatoria);
            abort_if($convocatoria->fecha_publicacion_resultados, 409, 'Los resultados publicados son definitivos.');
            abort_if(AuditoriaCalificacion::query()->where('id_evaluacion', $evaluation->id_evaluacion)->exists(), 409, 'La calificación ya tuvo su única modificación permitida.');
            abort_if((float) $evaluation->calificacion === (float) $data['calificacion'], 422, 'La calificación nueva debe ser diferente.');
            $previous = (float) $evaluation->calificacion;
            $evaluation->forceFill(['calificacion' => $data['calificacion']])->save();
            $audit = AuditoriaCalificacion::query()->create([
                'id_evaluacion' => $evaluation->id_evaluacion,
                'valor_anterior' => $previous,
                'valor_nuevo' => $data['calificacion'],
                'justificacion' => $data['justificacion'],
                'fecha' => now(),
                'id_usuario' => $request->user()->id_usuario,
            ]);
            $score = $calculator->paraPostulacion($postulacion);
            $postulacion->forceFill([
                'puntaje_examen' => $score['completo'] ? $score['puntaje'] : null,
                'puntaje_final' => null,
            ])->save();

            return $audit;
        });

        return response()->json(['data' => $this->auditoriaData($audit->load([
            'usuario', 'evaluacion.postulacion.postulante.persona', 'evaluacion.postulacion.oferta',
        ]))], 201);
    }

    public function reprogramarEvaluacion(Request $request, int $evaluacion)
    {
        Gate::authorize('privilege', ['Evaluaciones', 'Reprogramar']);
        $data = $request->validate([
            'fecha_nueva' => ['required', 'date', 'after:now'],
            'motivo' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $record = DB::transaction(function () use ($request, $evaluacion, $data): ReprogramacionEvaluacion {
            $evaluation = Evaluacion::query()->lockForUpdate()->findOrFail($evaluacion);
            abort_if($evaluation->fecha_programada === null, 409, 'La evaluación no tiene una fecha programada.');
            $postulacion = Postulacion::query()->lockForUpdate()->findOrFail($evaluation->id_postulacion);
            $convocatoria = Convocatoria::query()->lockForUpdate()->findOrFail($postulacion->oferta?->id_convocatoria);
            abort_if($convocatoria->fecha_publicacion_resultados || $convocatoria->fecha_finalizacion, 409, 'El proceso ya fue publicado o finalizado.');
            abort_if($evaluation->fecha_programada->equalTo($data['fecha_nueva']), 422, 'La nueva fecha debe ser diferente.');
            $previous = $evaluation->fecha_programada;
            $evaluation->forceFill(['fecha_programada' => $data['fecha_nueva']])->save();

            return ReprogramacionEvaluacion::query()->create([
                'id_evaluacion' => $evaluation->id_evaluacion,
                'fecha_anterior' => $previous,
                'fecha_nueva' => $data['fecha_nueva'],
                'motivo' => $data['motivo'],
                'fecha_registro' => now(),
                'id_usuario' => $request->user()->id_usuario,
            ]);
        });

        return response()->json(['data' => $record], 201);
    }

    private function resumen(Convocatoria $c): array
    {
        $offers = OfertaAuxiliatura::query()->where('id_convocatoria', $c->id_convocatoria)->get();
        $offerIds = $offers->pluck('id_oferta');
        $posts = Postulacion::query()->whereIn('id_oferta', $offerIds)->get();
        $states = $posts->groupBy(fn (Postulacion $p) => $p->estado_habilitacion ?? 'Pendiente')->map->count();
        $verifications = VerificacionRequisito::query()->whereIn('id_postulacion', $posts->pluck('id_postulacion'))->get()->groupBy('estado')->map->count();
        $enabled = $posts->where('estado_habilitacion', 'Habilitado');
        $published = $c->fecha_publicacion_resultados !== null;
        $designations = Designacion::query()->whereIn('id_postulacion', $posts->pluck('id_postulacion'))
            ->where(fn (Builder $q) => $q->whereNull('eliminado')->orWhere('eliminado', false))->count();
        $vacancies = (int) $offers->sum('cantidad_plazas');

        return [
            'id_convocatoria' => $c->id_convocatoria,
            'numero' => $c->numero,
            'gestion' => $c->gestion,
            'estado' => $c->estado,
            'fecha_publicacion_resultados' => $c->fecha_publicacion_resultados,
            'fecha_finalizacion' => $c->fecha_finalizacion,
            'postulaciones' => $posts->count(),
            'postulaciones_por_estado' => $states,
            'requisitos' => ['total' => $verifications->sum(), 'por_estado' => $verifications],
            'meritos' => ['completos' => $enabled->whereNotNull('puntaje_meritos')->count(), 'pendientes' => $enabled->whereNull('puntaje_meritos')->count()],
            'evaluaciones' => ['completas' => $enabled->whereNotNull('puntaje_examen')->count(), 'pendientes' => $enabled->whereNull('puntaje_examen')->count()],
            'resultados' => ['publicados' => $published, 'calculados' => $enabled->whereNotNull('puntaje_final')->count()],
            'plazas' => ['total' => $vacancies, 'designadas' => $designations, 'disponibles' => max(0, $vacancies - $designations)],
            'pendientes' => $this->pendientesOferta($posts->count(), $enabled->count(), $enabled->whereNull('puntaje_meritos')->count(), $enabled->whereNull('puntaje_examen')->count(), $enabled->whereNull('puntaje_final')->count(), max(0, $vacancies - $designations)),
        ];
    }

    private function pendientesOferta(int $posts, int $enabled, int $merits, int $exams, int $results, int $vacancies): array
    {
        $pending = [];
        if ($posts === 0) {
            $pending[] = 'Sin postulaciones';
        }
        if ($merits > 0) {
            $pending[] = 'Registro de méritos';
        }
        if ($exams > 0) {
            $pending[] = 'Evaluaciones de competencia';
        }
        if ($enabled > 0 && $results > 0) {
            $pending[] = 'Cálculo de resultados';
        }
        if ($vacancies > 0) {
            $pending[] = 'Designación de plazas';
        }

        return $pending;
    }

    private function auditoriaData(AuditoriaCalificacion $audit): array
    {
        $evaluation = $audit->evaluacion;
        $postulacion = $evaluation?->postulacion;

        return [
            'id_auditoria' => $audit->id_auditoria,
            'id_evaluacion' => $audit->id_evaluacion,
            'id_postulacion' => $postulacion?->id_postulacion,
            'convocatoria' => $postulacion?->oferta?->id_convocatoria,
            'postulante' => trim(($postulacion?->postulante?->persona?->nombres ?? '').' '.($postulacion?->postulante?->persona?->apellidos ?? '')),
            'valor_anterior' => (float) $audit->valor_anterior,
            'valor_nuevo' => (float) $audit->valor_nuevo,
            'justificacion' => $audit->justificacion,
            'fecha' => $audit->fecha,
            'usuario' => $audit->usuario?->nombre_usuario ?? $audit->usuario?->correo_acceso,
        ];
    }
}
