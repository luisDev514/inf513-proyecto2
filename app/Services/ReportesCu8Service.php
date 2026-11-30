<?php

namespace App\Services;

use App\Models\Convocatoria;
use App\Models\Designacion;
use App\Models\Evaluacion;
use App\Models\OfertaAuxiliatura;
use App\Models\Postulacion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ReportesCu8Service
{
    public function __construct(
        private readonly ResultadosCu6Service $resultados,
        private readonly CalcularPuntajeExamen $calculadorExamen,
    ) {}

    public function generar(array $filters): array
    {
        $offers = OfertaAuxiliatura::query()->with([
            'convocatoria', 'ofertaCatedra.materia', 'ofertaSalaComputo.tipoLaboratorio',
        ])->when($filters['convocatoria'] ?? null, fn (Builder $q, $id) => $q->where('id_convocatoria', $id))
            ->when(($filters['tipo'] ?? null) === 'Catedra', fn (Builder $q) => $q->whereHas('ofertaCatedra'))
            ->when(($filters['tipo'] ?? null) === 'Sala de Computo', fn (Builder $q) => $q->whereHas('ofertaSalaComputo'))
            ->when($filters['oferta'] ?? null, fn (Builder $q, $id) => $q->where('id_oferta', $id))
            ->orderBy('id_oferta')->get();
        $offerIds = $offers->pluck('id_oferta');
        $applications = Postulacion::query()->whereIn('id_oferta', $offerIds)->get();
        $applicationIds = $applications->pluck('id_postulacion');
        $applicantCount = Postulacion::query()->whereIn('id_oferta', $offerIds)->distinct('id_postulante')->count('id_postulante');
        $states = $applications->groupBy(fn (Postulacion $p) => $p->estado_habilitacion ?? 'Sin estado')->map->count();
        $enabled = $applications->where('estado_habilitacion', 'Habilitado');
        $evaluations = Evaluacion::query()->whereIn('id_postulacion', $applicationIds)->get();
        $graded = $evaluations->whereNotNull('calificacion')->pluck('calificacion');
        $pendingEvaluations = 0;
        $examComplete = [];
        foreach ($enabled as $application) {
            $complete = $this->calculadorExamen->paraPostulacion($application)['completo'];
            $examComplete[$application->id_postulacion] = $complete;
            if (! $complete) {
                $pendingEvaluations++;
            }
        }
        $activeDesignations = Designacion::query()->whereIn('id_postulacion', $applicationIds)
            ->where(fn (Builder $q) => $q->whereNull('eliminado')->orWhere('eliminado', false))
            ->with(['postulacion.postulante.persona', 'ofertaTurno.turno.horario', 'ofertaTurno.turno.aula'])->get();
        $vacancies = (int) $offers->sum('cantidad_plazas');
        $types = $offers->groupBy(fn (OfertaAuxiliatura $o) => $o->ofertaCatedra ? 'Catedra' : 'Sala de Computo')
            ->map(fn ($group, $type) => [
                'tipo' => $type,
                'ofertas' => $group->count(),
                'plazas' => (int) $group->sum('cantidad_plazas'),
                'postulaciones' => $applications->whereIn('id_oferta', $group->pluck('id_oferta'))->count(),
            ])->values();
        $offerReports = $offers->map(function (OfertaAuxiliatura $offer) use ($activeDesignations, $applications, $examComplete): array {
            $result = $this->resultados->detalleOferta((int) $offer->id_oferta);
            $published = $offer->convocatoria?->fecha_publicacion_resultados !== null;
            $enabled = $applications->where('id_oferta', $offer->id_oferta)->where('estado_habilitacion', 'Habilitado');
            $offerPendingEvaluations = $enabled->filter(fn (Postulacion $p) => ! ($examComplete[$p->id_postulacion] ?? false))->count();
            $designations = $activeDesignations->filter(fn (Designacion $d) => (int) $d->postulacion?->id_oferta === (int) $offer->id_oferta)
                ->map(fn (Designacion $d): array => [
                    'postulante' => trim(($d->postulacion?->postulante?->persona?->nombres ?? '').' '.($d->postulacion?->postulante?->persona?->apellidos ?? '')),
                    'turno' => $d->ofertaTurno?->turno?->id_turno,
                    'aula' => $d->ofertaTurno?->turno?->aula?->nombre,
                    'fecha_inicio' => $d->fecha_inicio,
                    'fecha_fin' => $d->fecha_fin,
                ])->values();

            return [
                'id_oferta' => $offer->id_oferta,
                'convocatoria' => $offer->id_convocatoria,
                'tipo' => $offer->ofertaCatedra ? 'Catedra' : 'Sala de Computo',
                'nombre' => $offer->ofertaCatedra?->materia?->nombre ?? $offer->ofertaSalaComputo?->tipoLaboratorio?->nombre,
                'plazas' => (int) $offer->cantidad_plazas,
                'ranking_publicado' => $published,
                'ranking' => $published ? $result['ranking'] : [],
                'empates' => $published ? $result['empates'] : [],
                'pendientes_evaluacion' => $offerPendingEvaluations,
                'designaciones' => $designations,
            ];
        })->values();

        return [
            'filtros' => $filters,
            'opciones' => [
                'convocatorias' => Convocatoria::query()->orderByDesc('id_convocatoria')->get(['id_convocatoria', 'numero', 'gestion']),
                'ofertas' => $offers->map(fn (OfertaAuxiliatura $o) => [
                    'id_oferta' => $o->id_oferta,
                    'nombre' => $o->ofertaCatedra?->materia?->nombre ?? $o->ofertaSalaComputo?->tipoLaboratorio?->nombre,
                    'tipo' => $o->ofertaCatedra ? 'Catedra' : 'Sala de Computo',
                ])->values(),
            ],
            'indicadores' => [
                'ofertas' => $offers->count(),
                'plazas' => $vacancies,
                'postulantes_unicos' => $applicantCount,
                'postulaciones' => $applications->count(),
                'habilitados' => $enabled->count(),
                'rechazados' => $applications->where('estado_habilitacion', 'Rechazado')->count(),
                'plazas_cubiertas' => $activeDesignations->count(),
                'plazas_vacantes' => max(0, $vacancies - $activeDesignations->count()),
            ],
            'por_tipo' => $types,
            'postulaciones_por_estado' => $states->map(fn (int $count, string $status) => ['estado' => $status, 'cantidad' => $count])->values(),
            'evaluaciones' => [
                'registradas' => $graded->count(),
                'pendientes' => $pendingEvaluations,
                'promedio_calificaciones_registradas' => $graded->isEmpty() ? null : round((float) $graded->avg(), 2),
                'minimo' => $graded->isEmpty() ? null : round((float) $graded->min(), 2),
                'maximo' => $graded->isEmpty() ? null : round((float) $graded->max(), 2),
            ],
            'por_materia' => $this->distribucionPorMateria($offerIds),
            'por_carrera' => $this->distribucionPorCarrera($offerIds),
            'por_laboratorio' => $this->distribucionPorLaboratorio($offerIds),
            'por_turno' => $this->distribucionPorTurno($activeDesignations),
            'ofertas_detalle' => $offerReports,
        ];
    }

    private function distribucionPorMateria($offerIds): array
    {
        return DB::table('Oferta_Catedra as oc')->join('Materia as m', 'm.id_materia', '=', 'oc.id_materia')
            ->join('Oferta_auxiliatura as o', 'o.id_oferta', '=', 'oc.id_oferta')
            ->leftJoin('Postulacion as p', 'p.id_oferta', '=', 'o.id_oferta')->whereIn('o.id_oferta', $offerIds)
            ->groupBy('m.id_materia', 'm.nombre')->select('m.id_materia as id', 'm.nombre', DB::raw('COUNT(DISTINCT o.id_oferta) as ofertas'), DB::raw('COUNT(DISTINCT p.id_postulacion) as postulaciones'))
            ->orderBy('m.nombre')->get()->map(fn ($r) => (array) $r)->all();
    }

    private function distribucionPorCarrera($offerIds): array
    {
        return DB::table('Oferta_Catedra as oc')->join('Carrera_materia as cm', 'cm.id_materia', '=', 'oc.id_materia')
            ->join('Carrera as c', 'c.id_carrera', '=', 'cm.id_carrera')->join('Oferta_auxiliatura as o', 'o.id_oferta', '=', 'oc.id_oferta')
            ->leftJoin('Postulacion as p', 'p.id_oferta', '=', 'o.id_oferta')->whereIn('o.id_oferta', $offerIds)
            ->groupBy('c.id_carrera', 'c.nombre')->select('c.id_carrera as id', 'c.nombre', DB::raw('COUNT(DISTINCT o.id_oferta) as ofertas'), DB::raw('COUNT(DISTINCT p.id_postulacion) as postulaciones'))
            ->orderBy('c.nombre')->get()->map(fn ($r) => (array) $r)->all();
    }

    private function distribucionPorLaboratorio($offerIds): array
    {
        return DB::table('Oferta_Sala_Computo as os')->join('Tipo_Laboratorio as l', 'l.id_tipo_laboratorio', '=', 'os.id_tipo_laboratorio')
            ->leftJoin('Postulacion as p', 'p.id_oferta', '=', 'os.id_oferta')->whereIn('os.id_oferta', $offerIds)
            ->groupBy('l.id_tipo_laboratorio', 'l.nombre')->select('l.id_tipo_laboratorio as id', 'l.nombre', DB::raw('COUNT(DISTINCT os.id_oferta) as ofertas'), DB::raw('COUNT(DISTINCT p.id_postulacion) as postulaciones'))
            ->orderBy('l.nombre')->get()->map(fn ($r) => (array) $r)->all();
    }

    private function distribucionPorTurno($designations): array
    {
        $ids = $designations->pluck('id_oferta_turno')->filter();
        if ($ids->isEmpty()) {
            return [];
        }

        return DB::table('Oferta_Turno as ot')->join('Turno as t', 't.id_turno', '=', 'ot.id_turno')
            ->leftJoin('Horario as h', 'h.id_horario', '=', 't.id_horario')->leftJoin('Aula as a', 'a.id_aula', '=', 't.id_aula')
            ->join('Designacion as d', 'd.id_oferta_turno', '=', 'ot.id_oferta_turno')->whereIn('ot.id_oferta_turno', $ids)
            ->groupBy('t.id_turno', 'h.hora_inicio', 'h.hora_fin', 'a.nombre')
            ->select('t.id_turno as id', 'h.hora_inicio', 'h.hora_fin', 'a.nombre as aula', DB::raw('COUNT(DISTINCT d.id_designacion) as designaciones'))
            ->orderBy('t.id_turno')->get()->map(fn ($r) => (array) $r)->all();
    }
}
