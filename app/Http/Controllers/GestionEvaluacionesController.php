<?php

namespace App\Http\Controllers;

use App\Models\AreaOferta;
use App\Models\AsignacionEvaluador;
use App\Models\Docente;
use App\Models\DocumentoPostulacion;
use App\Models\Evaluacion;
use App\Models\OfertaAuxiliatura;
use App\Models\Postulacion;
use App\Services\CalcularPuntajeExamen;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GestionEvaluacionesController extends Controller
{
    public function permisos(Request $request)
    {
        $user = $request->user();
        $esDocente = Docente::query()->where('id_persona', $user->id_persona)->exists();

        return response()->json(['data' => [
            'meritos' => Gate::forUser($user)->allows('privilege', ['Meritos', 'Listar']),
            'registrar_meritos' => Gate::forUser($user)->allows('privilege', ['Meritos', 'Registrar']),
            'asignar' => Gate::forUser($user)->allows('privilege', ['Evaluaciones', 'Asignar']),
            'listar' => Gate::forUser($user)->allows('privilege', ['Evaluaciones', 'Listar']),
            'evaluador' => $esDocente && Gate::forUser($user)->allows('privilege', ['Evaluaciones', 'Listar']),
            'registrar' => Gate::forUser($user)->allows('privilege', ['Evaluaciones', 'Registrar']),
        ]]);
    }

    public function meritos(Request $request)
    {
        Gate::authorize('privilege', ['Meritos', 'Listar']);
        $filters = $request->validate([
            'convocatoria' => ['nullable', 'integer', 'min:1'],
            'oferta' => ['nullable', 'integer', 'min:1'],
        ]);
        $query = Postulacion::query()->where('estado_habilitacion', 'Habilitado')
            ->with(['postulante.persona', 'oferta.convocatoria', 'oferta.ofertaCatedra.materia', 'oferta.ofertaSalaComputo.tipoLaboratorio'])
            ->when($filters['convocatoria'] ?? null, fn (Builder $q, $id) => $q->whereHas('oferta', fn (Builder $o) => $o->where('id_convocatoria', $id)))
            ->when($filters['oferta'] ?? null, fn (Builder $q, $id) => $q->where('id_oferta', $id))
            ->orderByDesc('id_postulacion');

        return response()->json($query->paginate(20)->through(fn (Postulacion $p) => $this->meritData($p)));
    }

    public function formularioMeritos(Request $request, int $postulacion): StreamedResponse
    {
        Gate::authorize('privilege', ['Meritos', 'Listar']);
        $p = Postulacion::query()->with('oferta')->findOrFail($postulacion);
        $documento = DocumentoPostulacion::query()->where('id_postulante', $p->id_postulante)
            ->where('id_convocatoria', $p->oferta->id_convocatoria)
            ->with('tipoDocumento')->get()->first(fn ($doc) => Str::contains($this->normalizar($doc->tipoDocumento?->nombre), 'merit'));
        abort_unless($documento && Storage::disk('local')->exists($documento->archivo), 404, 'Formulario oficial no disponible.');

        return Storage::disk('local')->download($documento->archivo, basename($documento->archivo));
    }

    public function consultarMerito(Request $request, int $postulacion)
    {
        Gate::authorize('privilege', ['Meritos', 'Listar']);

        return response()->json(['data' => $this->meritData(Postulacion::query()->with([
            'postulante.persona', 'oferta.convocatoria', 'oferta.ofertaCatedra.materia', 'oferta.ofertaSalaComputo.tipoLaboratorio',
        ])->findOrFail($postulacion))]);
    }

    public function registrarMeritos(Request $request, int $postulacion)
    {
        Gate::authorize('privilege', ['Meritos', 'Registrar']);
        $data = $request->validate(['puntaje_meritos' => ['required', 'numeric', 'min:0', 'max:40']]);
        $p = Postulacion::query()->with('oferta')->findOrFail($postulacion);
        abort_unless($p->estado_habilitacion === 'Habilitado', 409, 'Solo se registran méritos para postulaciones habilitadas.');
        abort_if($p->oferta?->convocatoria?->fecha_publicacion_resultados, 409, 'Los resultados publicados son definitivos.');
        $documento = DocumentoPostulacion::query()->where('id_postulante', $p->id_postulante)
            ->where('id_convocatoria', $p->oferta->id_convocatoria)->with('tipoDocumento')->get()
            ->first(fn ($doc) => Str::contains($this->normalizar($doc->tipoDocumento?->nombre), 'merit'));
        abort_unless($documento, 409, 'No se encontró el formulario oficial de méritos.');

        DB::transaction(function () use ($p, $data): void {
            Postulacion::query()->where('id_postulante', $p->id_postulante)
                ->whereHas('oferta', fn (Builder $q) => $q->where('id_convocatoria', $p->oferta->id_convocatoria))
                ->update(['puntaje_meritos' => $data['puntaje_meritos']]);
        });

        return response()->json(['data' => ['puntaje_meritos' => (float) $data['puntaje_meritos']]]);
    }

    public function ofertas(Request $request)
    {
        Gate::authorize('privilege', ['Evaluaciones', 'Asignar']);
        $offers = OfertaAuxiliatura::query()->with([
            'convocatoria', 'ofertaCatedra.materia', 'ofertaSalaComputo.tipoLaboratorio', 'ofertaSalaComputo.areas.areaConocimiento',
            'postulaciones' => fn (Builder $q) => $q->where('estado_habilitacion', 'Habilitado')->with('postulante.persona'),
        ])->orderByDesc('id_oferta')->paginate(20)->through(fn (OfertaAuxiliatura $offer) => $this->offerData($offer));

        return response()->json($offers);
    }

    public function docentes(Request $request)
    {
        Gate::authorize('privilege', ['Evaluaciones', 'Asignar']);

        return response()->json(['data' => Docente::query()->with('persona')->orderBy('id_persona')->get()->map(fn (Docente $docente) => [
            'id_docente' => $docente->id_persona,
            'nombre' => trim(($docente->persona?->nombres ?? '').' '.($docente->persona?->apellidos ?? '')),
        ])]);
    }

    public function asignaciones(Request $request)
    {
        Gate::authorize('privilege', ['Evaluaciones', 'Listar']);
        $data = $request->validate(['oferta' => ['nullable', 'integer', 'min:1']]);
        $query = AsignacionEvaluador::query()->with([
            'oferta.ofertaCatedra.materia', 'areaOferta.areaConocimiento', 'titular.persona', 'suplente.persona',
        ])->when($data['oferta'] ?? null, fn (Builder $q, $id) => $q->where('id_oferta', $id));

        return response()->json($query->paginate(20)->through(fn (AsignacionEvaluador $a) => $this->assignmentData($a)));
    }

    public function asignar(Request $request)
    {
        Gate::authorize('privilege', ['Evaluaciones', 'Asignar']);
        $data = $request->validate([
            'id_oferta' => ['required', 'integer', 'exists:Oferta_auxiliatura,id_oferta'],
            'id_area_oferta' => ['nullable', 'integer', 'exists:Area_Oferta,id_area_oferta'],
            'id_docente_titular' => ['required', 'integer', 'exists:Docente,id_persona'],
            'id_docente_suplente' => ['nullable', 'integer', 'different:id_docente_titular', 'exists:Docente,id_persona'],
        ]);
        $offer = OfertaAuxiliatura::query()->with(['ofertaCatedra', 'ofertaSalaComputo'])->findOrFail($data['id_oferta']);
        $isCatedra = $offer->ofertaCatedra !== null;
        abort_if(($isCatedra && ! empty($data['id_area_oferta'])) || (! $isCatedra && empty($data['id_area_oferta'])), 422,
            'Cátedra se asigna por oferta y Sala de Cómputo por área de oferta.');
        if (! $isCatedra) {
            $area = AreaOferta::query()->where('id_oferta', $offer->id_oferta)->findOrFail($data['id_area_oferta']);
        }
        $duplicate = AsignacionEvaluador::query()->where('id_oferta', $offer->id_oferta)
            ->when($isCatedra, fn (Builder $q) => $q->whereNull('id_area_oferta'), fn (Builder $q) => $q->where('id_area_oferta', $area->id_area_oferta))
            ->exists();
        abort_if($duplicate, 409, 'La unidad evaluable ya tiene una asignación.');
        $assignment = AsignacionEvaluador::query()->create($data);

        return response()->json(['data' => $this->assignmentData($assignment->load([
            'oferta.ofertaCatedra.materia', 'areaOferta.areaConocimiento', 'titular.persona', 'suplente.persona',
        ]))], 201);
    }

    public function mias(Request $request)
    {
        Gate::authorize('privilege', ['Evaluaciones', 'Listar']);
        $persona = (int) $request->user()->id_persona;
        abort_unless(Docente::query()->where('id_persona', $persona)->exists(), 403, 'La cuenta autenticada no corresponde a un docente.');
        $rows = AsignacionEvaluador::query()->where(fn (Builder $q) => $q->where('id_docente_titular', $persona)->orWhere('id_docente_suplente', $persona))
            ->with(['oferta.ofertaCatedra.materia', 'areaOferta.areaConocimiento', 'evaluaciones.postulacion.postulante.persona', 'evaluaciones.postulacion.oferta'])
            ->orderBy('id_oferta')->get();

        return response()->json(['data' => $rows->map(fn (AsignacionEvaluador $a) => [
            'asignacion' => $this->assignmentData($a),
            'postulantes' => Postulacion::query()->where('id_oferta', $a->id_oferta)->where('estado_habilitacion', 'Habilitado')
                ->with('postulante.persona')->get()->map(function (Postulacion $p) use ($a): array {
                    $evaluation = Evaluacion::query()->where('id_postulacion', $p->id_postulacion)
                        ->where('id_asignacion_evaluador', $a->id_asignacion_evaluador)->first();

                    return ['id_postulacion' => $p->id_postulacion, 'postulante' => trim(($p->postulante?->persona?->nombres ?? '').' '.($p->postulante?->persona?->apellidos ?? '')),
                        'calificacion' => $evaluation?->calificacion, 'id_evaluacion' => $evaluation?->id_evaluacion];
                }),
        ])]);
    }

    public function calificar(Request $request, int $postulacion, int $asignacion, CalcularPuntajeExamen $calculator)
    {
        Gate::authorize('privilege', ['Evaluaciones', 'Registrar']);
        $data = $request->validate(['calificacion' => ['required', 'numeric', 'min:0', 'max:100']]);
        $persona = (int) $request->user()->id_persona;
        $p = Postulacion::query()->with('oferta')->findOrFail($postulacion);
        abort_unless($p->estado_habilitacion === 'Habilitado', 409, 'Solo se califican postulaciones habilitadas.');
        abort_if($p->oferta?->convocatoria?->fecha_publicacion_resultados, 409, 'Los resultados publicados son definitivos.');
        $assignment = AsignacionEvaluador::query()->where('id_oferta', $p->id_oferta)->findOrFail($asignacion);
        abort_unless(in_array($persona, [(int) $assignment->id_docente_titular, (int) $assignment->id_docente_suplente], true), 403, 'El docente no pertenece a la asignación.');
        abort_if(Evaluacion::query()->where('id_postulacion', $p->id_postulacion)->where('id_asignacion_evaluador', $assignment->id_asignacion_evaluador)->exists(), 409, 'La calificación ya fue registrada.');
        $evaluation = DB::transaction(function () use ($request, $p, $assignment, $persona, $data, $calculator): Evaluacion {
            $evaluation = Evaluacion::query()->create([
                'id_postulacion' => $p->id_postulacion,
                'id_asignacion_evaluador' => $assignment->id_asignacion_evaluador,
                'fecha_realizacion' => now(),
                'calificacion' => $data['calificacion'],
                'id_docente_calificador' => $persona,
                'id_usuario_registro' => $request->user()->id_usuario,
            ]);
            $score = $calculator->paraPostulacion($p);
            if ($score['completo']) {
                $p->forceFill(['puntaje_examen' => $score['puntaje']])->save();
            }

            return $evaluation;
        });
        $score = $calculator->paraPostulacion($p->fresh());

        return response()->json(['data' => ['id_evaluacion' => $evaluation->id_evaluacion, 'calificacion' => (float) $evaluation->calificacion,
            'examen_completo' => $score['completo'], 'puntaje_examen' => $score['puntaje']]], 201);
    }

    public function avance(Request $request, CalcularPuntajeExamen $calculator)
    {
        Gate::authorize('privilege', ['Evaluaciones', 'Listar']);
        $data = $request->validate(['oferta' => ['nullable', 'integer', 'min:1']]);
        $offers = OfertaAuxiliatura::query()->with(['ofertaCatedra.materia', 'ofertaSalaComputo.tipoLaboratorio'])
            ->when($data['oferta'] ?? null, fn (Builder $q, $id) => $q->where('id_oferta', $id))->orderByDesc('id_oferta')->paginate(20);

        return response()->json($offers->through(function (OfertaAuxiliatura $offer) use ($calculator): array {
            $postulaciones = Postulacion::query()->where('id_oferta', $offer->id_oferta)->where('estado_habilitacion', 'Habilitado')->get();
            $scores = $postulaciones->map(fn (Postulacion $p) => $calculator->paraPostulacion($p));

            return ['id_oferta' => $offer->id_oferta, 'oferta' => $offer->ofertaCatedra?->materia?->nombre ?? $offer->ofertaSalaComputo?->tipoLaboratorio?->nombre,
                'habilitados' => $postulaciones->count(), 'evaluaciones_completas' => $scores->where('completo', true)->count(),
                'pendientes' => $scores->where('completo', false)->count(), 'puntajes' => $postulaciones->map(fn (Postulacion $p) => ['id_postulacion' => $p->id_postulacion, 'puntaje_examen' => $p->puntaje_examen])];
        }));
    }

    private function meritData(Postulacion $p): array
    {
        $doc = DocumentoPostulacion::query()->where('id_postulante', $p->id_postulante)->where('id_convocatoria', $p->oferta->id_convocatoria)
            ->with('tipoDocumento')->get()->first(fn ($d) => Str::contains($this->normalizar($d->tipoDocumento?->nombre), 'merit'));

        return ['id_postulacion' => $p->id_postulacion, 'id_postulante' => $p->id_postulante,
            'postulante' => trim(($p->postulante?->persona?->nombres ?? '').' '.($p->postulante?->persona?->apellidos ?? '')),
            'id_convocatoria' => $p->oferta->id_convocatoria, 'convocatoria' => $p->oferta->convocatoria?->numero.' / '.$p->oferta->convocatoria?->gestion,
            'oferta' => $p->oferta->ofertaCatedra?->materia?->nombre ?? $p->oferta->ofertaSalaComputo?->tipoLaboratorio?->nombre,
            'puntaje_meritos' => $p->puntaje_meritos, 'id_documento_meritos' => $doc?->id_documento];
    }

    private function offerData(OfertaAuxiliatura $offer): array
    {
        return ['id_oferta' => $offer->id_oferta, 'convocatoria' => $offer->convocatoria?->numero.' / '.$offer->convocatoria?->gestion,
            'tipo' => $offer->ofertaCatedra ? 'Cátedra' : 'Sala de Cómputo',
            'descripcion' => $offer->ofertaCatedra?->materia?->nombre ?? $offer->ofertaSalaComputo?->tipoLaboratorio?->nombre,
            'areas' => $offer->ofertaSalaComputo?->areas?->map(fn (AreaOferta $area) => ['id_area_oferta' => $area->id_area_oferta,
                'area' => $area->areaConocimiento?->nombre, 'ponderacion' => (float) $area->ponderacion]) ?? [],
            'postulantes_habilitados' => $offer->postulaciones->map(fn (Postulacion $p) => ['id_postulacion' => $p->id_postulacion,
                'nombre' => trim(($p->postulante?->persona?->nombres ?? '').' '.($p->postulante?->persona?->apellidos ?? ''))])];
    }

    private function assignmentData(AsignacionEvaluador $assignment): array
    {
        return ['id_asignacion_evaluador' => $assignment->id_asignacion_evaluador, 'id_oferta' => $assignment->id_oferta,
            'oferta' => $assignment->oferta?->ofertaCatedra?->materia?->nombre ?? $assignment->oferta?->ofertaSalaComputo?->tipoLaboratorio?->nombre,
            'area' => $assignment->areaOferta?->areaConocimiento?->nombre, 'id_area_oferta' => $assignment->id_area_oferta,
            'titular' => trim(($assignment->titular?->persona?->nombres ?? '').' '.($assignment->titular?->persona?->apellidos ?? '')),
            'id_docente_titular' => $assignment->id_docente_titular,
            'suplente' => $assignment->suplente ? trim(($assignment->suplente->persona?->nombres ?? '').' '.($assignment->suplente->persona?->apellidos ?? '')) : null,
            'id_docente_suplente' => $assignment->id_docente_suplente];
    }

    private function normalizar(?string $value): string
    {
        return Str::ascii(mb_strtolower(trim((string) $value)));
    }
}
