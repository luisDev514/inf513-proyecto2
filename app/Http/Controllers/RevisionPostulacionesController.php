<?php

namespace App\Http\Controllers;

use App\Models\DocumentoPostulacion;
use App\Models\Postulacion;
use App\Models\TipoDocumento;
use App\Models\VerificacionRequisito;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RevisionPostulacionesController extends Controller
{
    public function permisos(Request $request)
    {
        return response()->json(['data' => [
            'revisar' => Gate::forUser($request->user())->allows('privilege', ['Postulaciones', 'Validar']),
        ]]);
    }

    public function listar(Request $request)
    {
        Gate::authorize('privilege', ['Postulaciones', 'Validar']);
        $datos = $request->validate([
            'convocatoria' => ['nullable', 'integer', 'min:1'],
            'oferta' => ['nullable', 'integer', 'min:1'],
            'estado' => ['nullable', 'string', 'max:20'],
            'habilitacion' => ['nullable', 'string', 'max:20'],
        ]);
        $query = Postulacion::query()->with([
            'postulante.persona', 'oferta.convocatoria', 'oferta.ofertaCatedra.materia',
            'oferta.ofertaSalaComputo.tipoLaboratorio', 'verificacionesRequisitos',
        ])->when($datos['convocatoria'] ?? null, fn (Builder $q, $id) => $q->whereHas('oferta', fn (Builder $o) => $o->where('id_convocatoria', $id)))
            ->when($datos['oferta'] ?? null, fn (Builder $q, $id) => $q->where('id_oferta', $id))
            ->when($datos['habilitacion'] ?? null, fn (Builder $q, $estado) => $q->where('estado_habilitacion', $estado))
            ->when($datos['estado'] ?? null, function (Builder $q, $estado): void {
                if ($estado === 'Pendiente') {
                    $q->whereHas('verificacionesRequisitos', fn (Builder $v) => $v->whereNull('estado'));
                } else {
                    $q->whereHas('verificacionesRequisitos', fn (Builder $v) => $v->where('estado', $estado));
                }
            })
            ->orderByDesc('id_postulacion');

        return response()->json($query->paginate(20)->through(fn (Postulacion $p) => $this->resumen($p)));
    }

    public function detalle(int $postulacion)
    {
        Gate::authorize('privilege', ['Postulaciones', 'Validar']);
        $p = Postulacion::query()->with([
            'postulante.persona', 'oferta.convocatoria', 'oferta.ofertaCatedra.materia',
            'oferta.ofertaSalaComputo.tipoLaboratorio',
            'verificacionesRequisitos.requisitoConvocatoria', 'verificacionesRequisitos.documentos.tipoDocumento',
        ])->findOrFail($postulacion);

        return response()->json(['data' => $this->detalleData($p)]);
    }

    public function revisar(Request $request, int $postulacion, int $verificacion)
    {
        Gate::authorize('privilege', ['Postulaciones', 'Validar']);
        $datos = $request->validate([
            'estado' => ['required', 'in:Observado,Cumplido'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
        ]);
        $p = Postulacion::query()->with('verificacionesRequisitos')->findOrFail($postulacion);
        abort_if(in_array($p->estado_habilitacion, ['Habilitado', 'Rechazado'], true), 409, 'La decisión de habilitación ya es definitiva.');
        $v = $p->verificacionesRequisitos->firstWhere('id_verificacion', $verificacion);
        abort_unless($v, 404);
        abort_if($v->estado === 'Cumplido', 409, 'El requisito ya fue cumplido y no admite otra revisión.');

        DB::transaction(function () use ($p, $v, $datos, $request): void {
            $v->forceFill([
                'estado' => $datos['estado'],
                'observaciones' => $datos['estado'] === 'Observado' ? ($datos['observaciones'] ?? null) : null,
                'fecha_verificacion' => now(),
                'id_usuario_responsable' => $request->user()->id_usuario,
            ])->save();
            $this->actualizarHabilitacion($p, $request->user()->id_usuario);
        });

        return response()->json(['data' => $this->detalleData($p->fresh()->load([
            'postulante.persona', 'oferta.convocatoria', 'oferta.ofertaCatedra.materia',
            'oferta.ofertaSalaComputo.tipoLaboratorio', 'verificacionesRequisitos.requisitoConvocatoria',
            'verificacionesRequisitos.documentos.tipoDocumento',
        ]))]);
    }

    public function decision(int $postulacion)
    {
        Gate::authorize('privilege', ['Postulaciones', 'Validar']);
        $p = Postulacion::query()->with('verificacionesRequisitos')->findOrFail($postulacion);
        abort_if(in_array($p->estado_habilitacion, ['Habilitado', 'Rechazado'], true), 409, 'La decisión ya fue registrada.');
        $this->actualizarHabilitacion($p, request()->user()->id_usuario);
        abort_if($p->estado_habilitacion === null, 409, 'Aún hay requisitos pendientes u observados dentro del plazo.');

        return response()->json(['data' => [
            'id_postulacion' => $p->id_postulacion,
            'estado_habilitacion' => $p->estado_habilitacion,
            'fecha_habilitacion' => $p->fecha_habilitacion,
        ]]);
    }

    public function documento(int $documento): StreamedResponse
    {
        Gate::authorize('privilege', ['Postulaciones', 'Validar']);
        $registro = DocumentoPostulacion::query()->whereHas('verificaciones', fn (Builder $q) => $q->whereHas('postulacion'))
            ->findOrFail($documento);
        abort_unless(Storage::disk('local')->exists($registro->archivo), 404);

        return Storage::disk('local')->download($registro->archivo, basename($registro->archivo));
    }

    public function subsanar(Request $request, int $postulacion, int $verificacion)
    {
        Gate::authorize('privilege', ['Postulaciones', 'Registrar']);
        $persona = (int) $request->user()->id_persona;
        $datos = $request->validate(['id_tipo_documento' => ['required', 'integer', 'exists:Tipo_Documento,id_tipo_documento'], 'archivo' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240']]);
        $v = VerificacionRequisito::query()->with(['postulacion.oferta', 'requisitoConvocatoria'])
            ->where('id_postulacion', $postulacion)->findOrFail($verificacion);
        abort_unless((int) $v->postulacion->id_postulante === $persona, 404);
        abort_unless($v->estado === 'Observado' && $v->fecha_verificacion, 409, 'Este requisito no admite subsanación.');
        $deadline = Carbon::parse($v->fecha_verificacion)->addHours((int) config('auxiliatorias.subsanacion_horas', 48));
        abort_if(now()->greaterThan($deadline), 409, 'El plazo de subsanación finalizó.');
        abort_if(in_array($v->postulacion->estado_habilitacion, ['Habilitado', 'Rechazado'], true), 409);
        $tipo = TipoDocumento::query()->findOrFail($datos['id_tipo_documento']);
        abort_unless($this->normalizar($tipo->nombre) === $this->normalizar($v->requisitoConvocatoria->tipo_acreditacion), 422, 'El tipo de documento no corresponde al requisito observado.');

        $ruta = $request->file('archivo')->store('expedientes/'.(int) $v->postulacion->oferta->id_convocatoria.'/'.$persona, 'local');
        try {
            $registro = DB::transaction(function () use ($persona, $v, $tipo, $ruta): DocumentoPostulacion {
                $doc = DocumentoPostulacion::query()->updateOrCreate([
                    'id_postulante' => $persona,
                    'id_convocatoria' => $v->postulacion->oferta->id_convocatoria,
                    'id_tipo_documento' => $tipo->id_tipo_documento,
                ], ['archivo' => $ruta, 'fecha_carga' => now()]);
                $v->documentos()->syncWithoutDetaching([$doc->id_documento]);

                return $doc;
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($ruta);
            throw $error;
        }

        return response()->json(['data' => [
            'id_documento' => $registro->id_documento,
            'fecha_carga' => $registro->fecha_carga,
            'fecha_limite_subsanacion' => $deadline,
        ]], 201);
    }

    private function actualizarHabilitacion(Postulacion $p, int $usuario): void
    {
        $p->loadMissing('verificacionesRequisitos');
        $estados = $p->verificacionesRequisitos->pluck('estado');
        if ($estados->contains('Observado') || $estados->contains(null)) {
            $observadoVigente = $p->verificacionesRequisitos->contains(fn ($v) => $v->estado === 'Observado'
                && $v->fecha_verificacion && now()->lessThanOrEqualTo(Carbon::parse($v->fecha_verificacion)->addHours((int) config('auxiliatorias.subsanacion_horas', 48))));
            if ($observadoVigente || $estados->contains(null)) {
                return;
            }
        }
        $estado = $estados->every(fn ($value) => $value === 'Cumplido') ? 'Habilitado' : 'Rechazado';
        if ($p->estado_habilitacion !== $estado) {
            $p->forceFill(['estado_habilitacion' => $estado, 'fecha_habilitacion' => now(), 'id_usuario_revisor' => $usuario])->save();
        }
    }

    private function resumen(Postulacion $p): array
    {
        return [
            'id_postulacion' => $p->id_postulacion,
            'postulante' => trim(($p->postulante?->persona?->nombres ?? '').' '.($p->postulante?->persona?->apellidos ?? '')),
            'convocatoria' => ['id' => $p->oferta?->convocatoria?->id_convocatoria, 'numero' => $p->oferta?->convocatoria?->numero, 'gestion' => $p->oferta?->convocatoria?->gestion],
            'oferta' => ['id' => $p->id_oferta, 'descripcion' => $p->oferta?->ofertaCatedra?->materia?->nombre ?? $p->oferta?->ofertaSalaComputo?->tipoLaboratorio?->nombre],
            'estado_habilitacion' => $p->estado_habilitacion,
            'estado_requisitos' => $p->verificacionesRequisitos->contains(fn ($v) => $v->estado === 'Observado') ? 'Observado' : ($p->verificacionesRequisitos->contains(fn ($v) => $v->estado === null) ? 'Pendiente' : 'Revisado'),
        ];
    }

    private function detalleData(Postulacion $p): array
    {
        return $this->resumen($p) + ['requisitos' => $p->verificacionesRequisitos->map(fn ($v) => [
            'id_verificacion' => $v->id_verificacion,
            'id_convocatoria_requisito' => $v->id_convocatoria_requisito,
            'nombre' => $v->requisitoConvocatoria?->nombre,
            'descripcion' => $v->requisitoConvocatoria?->descripcion,
            'tipo_acreditacion' => $v->requisitoConvocatoria?->tipo_acreditacion,
            'estado' => $v->estado,
            'observaciones' => $v->observaciones,
            'fecha_verificacion' => $v->fecha_verificacion,
            'fecha_limite_subsanacion' => $v->estado === 'Observado' && $v->fecha_verificacion
                ? Carbon::parse($v->fecha_verificacion)->addHours((int) config('auxiliatorias.subsanacion_horas', 48)) : null,
            'documentos' => $v->documentos->map(fn ($d) => ['id_documento' => $d->id_documento, 'tipo' => $d->tipoDocumento?->nombre, 'fecha_carga' => $d->fecha_carga]),
        ])];
    }

    private function normalizar(?string $value): string
    {
        return Str::ascii(mb_strtolower(trim((string) $value)));
    }
}
