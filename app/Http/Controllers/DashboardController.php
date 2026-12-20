<?php

namespace App\Http\Controllers;

use App\Models\Convocatoria;
use App\Models\Designacion;
use App\Models\Evaluacion;
use App\Models\OfertaAuxiliatura;
use App\Models\Postulacion;
use App\Models\VerificacionRequisito;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $filters = $request->validate([
            'convocatoria' => ['nullable', 'integer', 'min:1', 'exists:Convocatoria,id_convocatoria'],
            'tipo' => ['nullable', 'in:Catedra,Sala de Computo'],
            'oferta' => ['nullable', 'integer', 'min:1', 'exists:Oferta_auxiliatura,id_oferta'],
        ]);
        $user = $request->user();
        $canReport = Gate::forUser($user)->allows('privilege', ['Reportes', 'Listar']);
        $canProcess = Gate::forUser($user)->allows('privilege', ['Proceso', 'Listar']);
        $canEvaluate = Gate::forUser($user)->allows('privilege', ['Evaluaciones', 'Listar']);
        $canResults = Gate::forUser($user)->allows('privilege', ['Resultados', 'Listar']);
        $canDesignate = Gate::forUser($user)->allows('privilege', ['Designaciones', 'Listar']);
        $canViewBusiness = $canReport || $canProcess || $canEvaluate || $canResults || $canDesignate;

        $offersQuery = OfertaAuxiliatura::query()
            ->with(['ofertaCatedra.materia', 'ofertaSalaComputo.tipoLaboratorio'])
            ->when($filters['convocatoria'] ?? null, fn (Builder $query, $id) => $query->where('id_convocatoria', $id))
            ->when(($filters['tipo'] ?? null) === 'Catedra', fn (Builder $query) => $query->whereHas('ofertaCatedra'))
            ->when(($filters['tipo'] ?? null) === 'Sala de Computo', fn (Builder $query) => $query->whereHas('ofertaSalaComputo'))
            ->when($filters['oferta'] ?? null, fn (Builder $query, $id) => $query->where('id_oferta', $id));
        $offers = $canViewBusiness ? $offersQuery->orderBy('id_oferta')->get() : collect();
        $offerIds = $offers->pluck('id_oferta');
        $applications = Postulacion::query()->whereIn('id_oferta', $offerIds);
        $applicationCount = $offerIds->isEmpty() ? 0 : (clone $applications)->count();
        $applicantCount = $offerIds->isEmpty() ? 0 : (clone $applications)->distinct()->count('id_postulante');
        $applicationIds = (clone $applications)->select('id_postulacion');
        $enabled = fn () => (clone $applications)->where('estado_habilitacion', 'Habilitado');
        $enabledCount = $offerIds->isEmpty() ? 0 : $enabled()->count();
        $stateRows = $offerIds->isEmpty() ? collect() : (clone $applications)
            ->selectRaw("COALESCE(estado_habilitacion, 'Pendiente') as estado, COUNT(*) as cantidad")
            ->groupByRaw("COALESCE(estado_habilitacion, 'Pendiente')")->get();
        $states = $stateRows->map(fn ($row) => [
            'estado' => $row->estado,
            'cantidad' => (int) $row->cantidad,
        ]);
        $perOffer = $offerIds->isEmpty() ? collect() : (clone $applications)
            ->selectRaw('id_oferta, COUNT(*) as postulaciones, SUM(CASE WHEN estado_habilitacion = ? THEN 1 ELSE 0 END) as habilitados', ['Habilitado'])
            ->groupBy('id_oferta')->get()->keyBy('id_oferta');
        $designations = $applicationCount === 0
            ? 0
            : Designacion::query()->whereIn('id_postulacion', clone $applicationIds)
                ->where(fn (Builder $query) => $query->whereNull('eliminado')->orWhere('eliminado', false))->count();
        $vacancies = (int) $offers->sum('cantidad_plazas');

        $sections = [
            'resumen' => $canReport,
            'proceso' => $canProcess,
            'evaluaciones' => $canEvaluate,
            'resultados' => $canResults,
            'designaciones' => $canDesignate,
        ];

        $summary = [];
        if ($canReport) {
            $summary = [
                'ofertas' => $offers->count(),
                'plazas' => $vacancies,
                'postulantes_unicos' => $applicantCount,
                'postulaciones' => $applicationCount,
                'habilitados' => $enabledCount,
                'rechazados' => $offerIds->isEmpty() ? 0 : (clone $applications)
                    ->where('estado_habilitacion', 'Rechazado')->count(),
                'plazas_cubiertas' => $designations,
                'plazas_vacantes' => max(0, $vacancies - $designations),
            ];
        }

        $process = [];
        if ($canProcess) {
            $verificationCounts = $applicationCount === 0
                ? collect()
                : VerificacionRequisito::query()->whereIn('id_postulacion', clone $applicationIds)
                    ->selectRaw('estado, COUNT(*) as cantidad')->groupBy('estado')->get()
                    ->mapWithKeys(fn ($row) => [$row->estado => (int) $row->cantidad]);
            $verificationsTotal = (int) $verificationCounts->sum();
            $process = [
                'requisitos' => [
                    'revisados' => (int) ($verificationCounts->get('Observado', 0) + $verificationCounts->get('Cumplido', 0)),
                    'pendientes' => max(0, $verificationsTotal - (int) ($verificationCounts->get('Observado', 0) + $verificationCounts->get('Cumplido', 0))),
                    'total' => $verificationsTotal,
                    'por_estado' => $verificationCounts,
                ],
                'meritos' => [
                    'completos' => $enabled()->whereNotNull('puntaje_meritos')->count(),
                    'pendientes' => $enabled()->whereNull('puntaje_meritos')->count(),
                ],
                'evaluaciones' => [
                    'completas' => $enabled()->whereNotNull('puntaje_examen')->count(),
                    'pendientes' => $enabled()->whereNull('puntaje_examen')->count(),
                ],
                'resultados' => [
                    'calculados' => $enabled()->whereNotNull('puntaje_final')->count(),
                    'publicados' => $filters['convocatoria'] ?? null
                        ? Convocatoria::query()->whereKey($filters['convocatoria'])->whereNotNull('fecha_publicacion_resultados')->count()
                        : Convocatoria::query()->whereIn('id_convocatoria', $offers->pluck('id_convocatoria'))
                            ->whereNotNull('fecha_publicacion_resultados')->count(),
                ],
            ];
        }

        $evaluationSummary = [];
        if ($canEvaluate) {
            $evaluationSummary = [
                'registradas' => $applicationCount === 0 ? 0 : Evaluacion::query()
                    ->whereIn('id_postulacion', clone $applicationIds)->whereNotNull('calificacion')->count(),
                'pendientes' => $enabled()->whereNull('puntaje_examen')->count(),
            ];
        }

        $resultSummary = [];
        if ($canResults) {
            $resultSummary = [
                'calculados' => $enabled()->whereNotNull('puntaje_final')->count(),
                'publicados' => $offers->pluck('id_convocatoria')->unique()->isEmpty() ? 0
                    : Convocatoria::query()->whereIn('id_convocatoria', $offers->pluck('id_convocatoria')->unique())
                        ->whereNotNull('fecha_publicacion_resultados')->count(),
            ];
        }

        $designationSummary = [];
        if ($canDesignate) {
            $designationSummary = [
                'cubiertas' => $designations,
                'vacantes' => max(0, $vacancies - $designations),
            ];
        }

        $byType = $canReport
            ? $offers->groupBy(fn (OfertaAuxiliatura $offer) => $offer->ofertaCatedra ? 'Catedra' : 'Sala de Computo')
                ->map(fn ($group, string $type) => [
                    'tipo' => $type,
                    'ofertas' => $group->count(),
                    'plazas' => (int) $group->sum('cantidad_plazas'),
                    'postulaciones' => (int) $group->sum(fn (OfertaAuxiliatura $offer) => (int) ($perOffer->get($offer->id_oferta)?->postulaciones ?? 0)),
                ])->values()
            : collect();

        $offersData = $canReport ? $offers->map(fn (OfertaAuxiliatura $offer) => [
            'id_oferta' => $offer->id_oferta,
            'nombre' => $offer->ofertaCatedra?->materia?->nombre
                ?? $offer->ofertaSalaComputo?->tipoLaboratorio?->nombre
                ?? 'Oferta '.$offer->id_oferta,
            'tipo' => $offer->ofertaCatedra ? 'Cátedra' : 'Sala de Cómputo',
            'plazas' => (int) $offer->cantidad_plazas,
            'postulaciones' => (int) ($perOffer->get($offer->id_oferta)?->postulaciones ?? 0),
            'habilitados' => (int) ($perOffer->get($offer->id_oferta)?->habilitados ?? 0),
        ])->values() : collect();

        return response()->json(['data' => [
            'opciones' => [
                'convocatorias' => $canViewBusiness
                    ? Convocatoria::query()->orderByDesc('id_convocatoria')
                        ->get(['id_convocatoria', 'numero', 'gestion'])
                    : [],
                'ofertas' => $offers->map(fn (OfertaAuxiliatura $offer) => [
                    'id_oferta' => $offer->id_oferta,
                    'nombre' => $offer->ofertaCatedra?->materia?->nombre
                        ?? $offer->ofertaSalaComputo?->tipoLaboratorio?->nombre,
                    'tipo' => $offer->ofertaCatedra ? 'Catedra' : 'Sala de Computo',
                ])->values(),
            ],
            'filtros' => $filters,
            'secciones' => $sections,
            'indicadores' => $summary,
            'postulaciones_por_estado' => $canReport ? $states : [],
            'por_tipo' => $byType,
            'proceso' => $process,
            'evaluaciones' => $evaluationSummary,
            'resultados' => $resultSummary,
            'designaciones' => $designationSummary,
            'ofertas' => $offersData,
        ]]);
    }
}
