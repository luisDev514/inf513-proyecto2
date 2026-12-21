<?php

namespace App\Http\Controllers;

use App\Models\Convocatoria;
use App\Models\Designacion;
use App\Models\OfertaAuxiliatura;
use App\Models\OfertaTurno;
use App\Models\Postulacion;
use App\Models\Turno;
use App\Services\ResultadosCu6Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class GestionResultadosController extends Controller
{
    public function permisos(Request $request)
    {
        $user = $request->user();

        return response()->json(['data' => [
            'listar' => Gate::forUser($user)->allows('privilege', ['Resultados', 'Listar']),
            'calcular' => Gate::forUser($user)->allows('privilege', ['Resultados', 'Calcular']),
            'publicar' => Gate::forUser($user)->allows('privilege', ['Resultados', 'Publicar']),
            'designar' => Gate::forUser($user)->allows('privilege', ['Designaciones', 'Registrar']),
            'designaciones' => Gate::forUser($user)->allows('privilege', ['Designaciones', 'Listar']),
        ]]);
    }

    public function ofertas(Request $request, ResultadosCu6Service $service)
    {
        Gate::authorize('privilege', ['Resultados', 'Listar']);
        $filters = $request->validate(['convocatoria' => ['nullable', 'integer', 'min:1']]);
        $offers = OfertaAuxiliatura::query()->with('convocatoria', 'ofertaCatedra.materia', 'ofertaSalaComputo.tipoLaboratorio')
            ->when($filters['convocatoria'] ?? null, fn (Builder $q, $id) => $q->where('id_convocatoria', $id))
            ->orderByDesc('id_oferta')->paginate(20);

        return response()->json($offers->through(function (OfertaAuxiliatura $offer) use ($service): array {
            $result = $service->detalleOferta((int) $offer->id_oferta);

            return [
                'id_oferta' => $offer->id_oferta,
                'id_convocatoria' => $offer->id_convocatoria,
                'convocatoria' => $offer->convocatoria?->numero.' / '.$offer->convocatoria?->gestion,
                'publicada' => $offer->convocatoria?->fecha_publicacion_resultados !== null,
                'tipo' => $offer->ofertaCatedra ? 'Cátedra' : 'Sala de Cómputo',
                'oferta' => $offer->ofertaCatedra?->materia?->nombre ?? $offer->ofertaSalaComputo?->tipoLaboratorio?->nombre,
                'plazas' => (int) $offer->cantidad_plazas,
                'designadas' => Designacion::query()->whereHas('postulacion', fn (Builder $q) => $q->where('id_oferta', $offer->id_oferta))
                    ->where(fn (Builder $q) => $q->whereNull('eliminado')->orWhere('eliminado', false))->count(),
                'pendientes' => count($result['pendientes']),
                'completo' => $result['completo'],
            ];
        }));
    }

    public function detalleOferta(int $oferta, ResultadosCu6Service $service)
    {
        Gate::authorize('privilege', ['Resultados', 'Listar']);
        $record = OfertaAuxiliatura::query()->with('convocatoria', 'ofertaCatedra.materia', 'ofertaSalaComputo.tipoLaboratorio', 'ofertaSalaComputo.areas.areaConocimiento')
            ->findOrFail($oferta);
        $resultados = $service->detalleOferta($oferta);
        $designaciones = Designacion::query()->whereHas('postulacion', fn (Builder $q) => $q->where('id_oferta', $oferta))
            ->where(fn (Builder $q) => $q->whereNull('eliminado')->orWhere('eliminado', false))
            ->with(['postulacion.postulante.persona', 'ofertaTurno.turno.horario', 'ofertaTurno.turno.aula'])
            ->orderBy('id_designacion')->get()->map(fn (Designacion $d) => $this->datosDesignacion($d));

        return response()->json(['data' => [
            'id_oferta' => $record->id_oferta,
            'id_convocatoria' => $record->id_convocatoria,
            'convocatoria' => ['numero' => $record->convocatoria?->numero, 'gestion' => $record->convocatoria?->gestion,
                'fecha_inicio_evaluacion' => $record->convocatoria?->fecha_inicio_evaluacion,
                'fecha_publicacion_resultados' => $record->convocatoria?->fecha_publicacion_resultados,
                'fecha_finalizacion' => $record->convocatoria?->fecha_finalizacion,
                'estado' => $record->convocatoria?->estado],
            'tipo' => $record->ofertaCatedra ? 'Cátedra' : 'Sala de Cómputo',
            'oferta' => $record->ofertaCatedra?->materia?->nombre ?? $record->ofertaSalaComputo?->tipoLaboratorio?->nombre,
            'plazas' => (int) $record->cantidad_plazas,
            'areas' => $record->ofertaSalaComputo?->areas?->map(fn ($area) => ['nombre' => $area->areaConocimiento?->nombre, 'ponderacion' => (float) $area->ponderacion]) ?? [],
            ...$resultados,
            'designaciones' => $designaciones,
            'turnos' => $record->ofertaSalaComputo
                ? Turno::query()->with('horario', 'aula')->orderBy('id_turno')->get()->map(fn (Turno $turno) => [
                    'id_turno' => $turno->id_turno,
                    'etiqueta' => trim(($turno->horario?->hora_inicio ?? '').'–'.($turno->horario?->hora_fin ?? '').' · '.($turno->aula?->nombre ?? 'Aula')),
                ]) : [],
        ]]);
    }

    public function calcular(Request $request, int $oferta, ResultadosCu6Service $service)
    {
        Gate::authorize('privilege', ['Resultados', 'Calcular']);

        return response()->json(['data' => $service->calcularOferta($oferta, (int) $request->user()->id_usuario)]);
    }

    public function publicar(int $convocatoria, ResultadosCu6Service $service)
    {
        Gate::authorize('privilege', ['Resultados', 'Publicar']);
        $service->publicarConvocatoria($convocatoria);

        return response()->json(['data' => Convocatoria::query()->findOrFail($convocatoria)->only(['id_convocatoria', 'fecha_publicacion_resultados'])]);
    }

    public function designaciones(Request $request)
    {
        Gate::authorize('privilege', ['Designaciones', 'Listar']);
        $filters = $request->validate(['oferta' => ['nullable', 'integer', 'min:1']]);
        $query = Designacion::query()->where(fn (Builder $q) => $q->whereNull('eliminado')->orWhere('eliminado', false))
            ->with(['postulacion.postulante.persona', 'postulacion.oferta.ofertaCatedra.materia', 'postulacion.oferta.ofertaSalaComputo.tipoLaboratorio', 'ofertaTurno.turno.horario', 'ofertaTurno.turno.aula'])
            ->when($filters['oferta'] ?? null, fn (Builder $q, $id) => $q->whereHas('postulacion', fn (Builder $p) => $p->where('id_oferta', $id)))
            ->orderByDesc('id_designacion');

        return response()->json($query->paginate(20)->through(fn (Designacion $d) => $this->datosDesignacion($d)));
    }

    public function asignar(Request $request)
    {
        Gate::authorize('privilege', ['Designaciones', 'Registrar']);
        $data = $request->validate([
            'id_postulacion' => ['required', 'integer', 'exists:Postulacion,id_postulacion'],
            'id_turno' => ['nullable', 'integer', 'exists:Turno,id_turno'],
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
        ]);
        $designacion = DB::transaction(function () use ($data, $request): Designacion {
            $postulacion = Postulacion::query()->with('oferta.ofertaCatedra', 'oferta.ofertaSalaComputo')
                ->findOrFail($data['id_postulacion']);
            $oferta = OfertaAuxiliatura::query()->lockForUpdate()->findOrFail($postulacion->id_oferta);
            $convocatoria = Convocatoria::query()->lockForUpdate()->findOrFail($oferta->id_convocatoria);
            abort_unless($convocatoria->fecha_publicacion_resultados, 409, 'Los resultados deben estar publicados antes de designar.');
            abort_if(mb_strtolower((string) $convocatoria->estado) === 'finalizada', 409, 'El proceso ya fue finalizado.');
            abort_unless($postulacion->estado_habilitacion === 'Habilitado'
                && $postulacion->puntaje_meritos !== null && $postulacion->puntaje_examen !== null && $postulacion->puntaje_final !== null,
                409, 'Solo se pueden designar postulaciones habilitadas con resultado completo.');
            abort_if(Designacion::query()->where('id_postulacion', $postulacion->id_postulacion)->exists(), 409, 'La postulación ya tiene una designación registrada.');
            $isCatedra = $postulacion->oferta->ofertaCatedra !== null;
            abort_if($isCatedra && ! empty($data['id_turno']), 422, 'Cátedra no utiliza turno.');
            abort_if(! $isCatedra && empty($data['id_turno']), 422, 'Sala de Cómputo requiere un turno.');
            $turnoOferta = null;
            if (! $isCatedra) {
                $turnoOferta = OfertaTurno::query()->firstOrCreate([
                    'id_oferta' => $oferta->id_oferta,
                    'id_turno' => $data['id_turno'],
                ]);
                $turnoOferta->load('turno.horario');
                $this->validarSolapamiento((int) $postulacion->id_postulante, $turnoOferta,
                    $data['fecha_inicio'] ?? null, $data['fecha_fin'] ?? null);
            }
            $activas = Designacion::query()->whereHas('postulacion', fn (Builder $q) => $q->where('id_oferta', $oferta->id_oferta))
                ->where(fn (Builder $q) => $q->whereNull('eliminado')->orWhere('eliminado', false))->count();
            abort_if($activas >= (int) $oferta->cantidad_plazas, 409, 'No quedan plazas disponibles para esta oferta.');

            return Designacion::query()->create([
                'id_postulacion' => $postulacion->id_postulacion,
                'id_oferta_turno' => $turnoOferta?->id_oferta_turno,
                'fecha_inicio' => $data['fecha_inicio'] ?? null,
                'fecha_fin' => $data['fecha_fin'] ?? null,
                'eliminado' => false,
                'id_usuario_designacion' => $request->user()->id_usuario,
            ]);
        });

        return response()->json(['data' => $this->datosDesignacion($designacion->load([
            'postulacion.postulante.persona', 'postulacion.oferta.ofertaCatedra.materia', 'postulacion.oferta.ofertaSalaComputo.tipoLaboratorio',
            'ofertaTurno.turno.horario', 'ofertaTurno.turno.aula',
        ]))], 201);
    }

    public function eliminarDesignacion(Request $request, int $designacion)
    {
        Gate::authorize('privilege', ['Designaciones', 'Registrar']);
        $data = $request->validate(['justificacion' => ['required', 'string', 'min:10', 'max:2000']]);
        DB::transaction(function () use ($request, $designacion, $data): void {
            $record = Designacion::query()->lockForUpdate()->findOrFail($designacion);
            abort_if($record->eliminado, 409, 'La designación ya fue dada de baja.');
            $convocatoria = $record->postulacion?->oferta?->convocatoria;
            abort_if(mb_strtolower((string) $convocatoria?->estado) === 'finalizada', 409, 'El proceso ya fue finalizado.');
            $record->forceFill([
                'eliminado' => true,
                'fecha_eliminacion' => now(),
                'justificacion_eliminacion' => $data['justificacion'],
                'id_usuario_eliminacion' => $request->user()->id_usuario,
            ])->save();
        });

        return response()->json(['data' => ['id_designacion' => $designacion, 'eliminado' => true]]);
    }

    public function finalizar(int $convocatoria)
    {
        Gate::authorize('privilege', ['Designaciones', 'Registrar']);
        DB::transaction(function () use ($convocatoria): void {
            $call = Convocatoria::query()->lockForUpdate()->findOrFail($convocatoria);
            abort_unless($call->fecha_publicacion_resultados, 409, 'Debe publicar los resultados antes de finalizar el proceso.');
            if (mb_strtolower((string) $call->estado) === 'finalizada') {
                return;
            }
            $offerIds = OfertaAuxiliatura::query()->where('id_convocatoria', $convocatoria)->pluck('id_oferta');
            $incompletos = Postulacion::query()->whereIn('id_oferta', $offerIds)->where('estado_habilitacion', 'Habilitado')
                ->where(fn (Builder $q) => $q->whereNull('puntaje_meritos')->orWhereNull('puntaje_examen')->orWhereNull('puntaje_final'))->exists();
            abort_if($incompletos, 409, 'No se puede finalizar con resultados incompletos.');
            $fechaFinalizacion = $call->fecha_finalizacion;
            if (! $fechaFinalizacion || Carbon::parse($fechaFinalizacion)->isFuture()) {
                $fechaFinalizacion = now();
            }
            $call->forceFill(['estado' => 'Finalizada', 'fecha_finalizacion' => $fechaFinalizacion])->save();
        });

        return response()->json(['data' => Convocatoria::query()->findOrFail($convocatoria)->only(['id_convocatoria', 'fecha_finalizacion'])]);
    }

    public function propios(Request $request)
    {
        Gate::authorize('privilege', ['Postulaciones', 'Listar']);
        $persona = (int) $request->user()->id_persona;
        $rows = Postulacion::query()->where('id_postulante', $persona)->where('estado_habilitacion', 'Habilitado')
            ->whereHas('oferta.convocatoria', fn (Builder $q) => $q->whereNotNull('fecha_publicacion_resultados'))
            ->with(['oferta.convocatoria', 'oferta.ofertaCatedra.materia', 'oferta.ofertaSalaComputo.tipoLaboratorio', 'designacion.ofertaTurno.turno.horario', 'designacion.ofertaTurno.turno.aula'])
            ->orderByDesc('id_postulacion')->paginate(20)->through(fn (Postulacion $p) => [
                'id_postulacion' => $p->id_postulacion,
                'convocatoria' => $p->oferta?->convocatoria?->numero.' / '.$p->oferta?->convocatoria?->gestion,
                'oferta' => $p->oferta?->ofertaCatedra?->materia?->nombre ?? $p->oferta?->ofertaSalaComputo?->tipoLaboratorio?->nombre,
                'puntaje_meritos' => $p->puntaje_meritos, 'puntaje_examen' => $p->puntaje_examen, 'puntaje_final' => $p->puntaje_final,
                'designacion' => $p->designacion && ! $p->designacion->eliminado ? $this->datosDesignacion($p->designacion) : null,
            ]);

        return response()->json($rows);
    }

    private function validarSolapamiento(int $persona, OfertaTurno $nuevo, ?string $fechaInicio, ?string $fechaFin): void
    {
        $horarioNuevo = $nuevo->turno?->horario;
        abort_unless($horarioNuevo, 409, 'El turno ofertado no tiene horario disponible.');
        $activas = Designacion::query()->where(fn (Builder $q) => $q->whereNull('eliminado')->orWhere('eliminado', false))
            ->whereNotNull('id_oferta_turno')->whereHas('postulacion', fn (Builder $q) => $q->where('id_postulante', $persona))
            ->with('ofertaTurno.turno.horario')->get();
        foreach ($activas as $designacion) {
            $horario = $designacion->ofertaTurno?->turno?->horario;
            $periodoNoSeCruza = ($fechaFin && $designacion->fecha_inicio && $fechaFin < $designacion->fecha_inicio->toDateString())
                || ($designacion->fecha_fin && $fechaInicio && $designacion->fecha_fin->toDateString() < $fechaInicio);
            if (! $periodoNoSeCruza && $horario
                && $horarioNuevo->hora_inicio < $horario->hora_fin && $horarioNuevo->hora_fin > $horario->hora_inicio) {
                throw ValidationException::withMessages(['id_oferta_turno' => ['El turno se solapa con otra designación activa del postulante.']]);
            }
        }
    }

    private function datosDesignacion(Designacion $designacion): array
    {
        $p = $designacion->postulacion;
        $turno = $designacion->ofertaTurno?->turno;

        return ['id_designacion' => $designacion->id_designacion, 'id_postulacion' => $p?->id_postulacion,
            'postulante' => trim(($p?->postulante?->persona?->nombres ?? '').' '.($p?->postulante?->persona?->apellidos ?? '')),
            'id_oferta' => $p?->id_oferta, 'oferta' => $p?->oferta?->ofertaCatedra?->materia?->nombre ?? $p?->oferta?->ofertaSalaComputo?->tipoLaboratorio?->nombre,
            'puntaje_final' => $p?->puntaje_final, 'turno' => $turno ? trim(($turno->horario?->hora_inicio ?? '').'–'.($turno->horario?->hora_fin ?? '').' · '.($turno->aula?->nombre ?? '')) : null,
            'fecha_inicio' => $designacion->fecha_inicio?->toDateString(), 'fecha_fin' => $designacion->fecha_fin?->toDateString(),
            'id_usuario_designacion' => $designacion->id_usuario_designacion];
    }
}
