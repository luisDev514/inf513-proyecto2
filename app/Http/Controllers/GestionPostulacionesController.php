<?php

namespace App\Http\Controllers;

use App\Http\Resources\PostulacionResource;
use App\Models\Convocatoria;
use App\Models\ConvocatoriaRequisito;
use App\Models\DocumentoPostulacion;
use App\Models\OfertaAuxiliatura;
use App\Models\Postulacion;
use App\Models\Postulante;
use App\Models\TipoDocumento;
use App\Models\VerificacionRequisito;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class GestionPostulacionesController extends Controller
{
    public function permisos(Request $request)
    {
        $usuario = $request->user();

        return response()->json(['data' => [
            'listar' => Gate::forUser($usuario)->allows('privilege', ['Postulaciones', 'Listar']),
            'registrar' => Gate::forUser($usuario)->allows('privilege', ['Postulaciones', 'Registrar']),
            'validar' => Gate::forUser($usuario)->allows('privilege', ['Postulaciones', 'Validar']),
            'ofertas' => Gate::forUser($usuario)->allows('privilege', ['Postulaciones', 'Listar']),
        ]]);
    }

    public function listar(Request $request)
    {
        Gate::authorize('privilege', ['Postulaciones', 'Listar']);
        $persona = $this->asegurarPostulante($request);

        $postulaciones = Postulacion::query()
            ->where('id_postulante', $persona)
            ->with(['oferta.convocatoria', 'oferta.ofertaCatedra.materia', 'oferta.ofertaSalaComputo.tipoLaboratorio'])
            ->orderByDesc('id_postulacion')
            ->paginate(20);

        return PostulacionResource::collection($postulaciones);
    }

    public function ofertas(Request $request)
    {
        Gate::authorize('privilege', ['Postulaciones', 'Listar']);
        $persona = $this->asegurarPostulante($request);
        $ofertas = OfertaAuxiliatura::query()
            ->whereHas('convocatoria', fn (Builder $consulta) => $this->consultaConvocatoriaAbierta($consulta))
            ->whereDoesntHave('postulaciones', fn (Builder $consulta) => $consulta->where('id_postulante', $persona))
            ->with(['convocatoria', 'ofertaCatedra.materia', 'ofertaSalaComputo.tipoLaboratorio'])
            ->orderBy('id_oferta')
            ->paginate(12);

        $ofertas->through(fn (OfertaAuxiliatura $oferta): array => $this->datosOferta($oferta));

        return response()->json($ofertas);
    }

    public function consultarOferta(Request $request, int $oferta)
    {
        Gate::authorize('privilege', ['Postulaciones', 'Listar']);
        $persona = $this->asegurarPostulante($request);
        $registro = OfertaAuxiliatura::query()
            ->whereHas('convocatoria', fn (Builder $consulta) => $this->consultaConvocatoriaAbierta($consulta))
            ->whereDoesntHave('postulaciones', fn (Builder $consulta) => $consulta->where('id_postulante', $persona))
            ->with(['convocatoria.requisitos', 'ofertaCatedra.materia', 'ofertaSalaComputo.tipoLaboratorio'])
            ->findOrFail($oferta);

        return response()->json(['data' => $this->datosOferta($registro, true, $persona)]);
    }

    public function registrar(Request $request)
    {
        Gate::authorize('privilege', ['Postulaciones', 'Registrar']);
        $datos = $request->validate(['id_oferta' => ['required', 'integer', 'min:1']]);
        $persona = $this->asegurarPostulante($request);

        $postulacion = DB::transaction(function () use ($datos, $persona): Postulacion {
            $oferta = OfertaAuxiliatura::query()->findOrFail((int) $datos['id_oferta']);
            $convocatoria = Convocatoria::query()->lockForUpdate()->findOrFail($oferta->id_convocatoria);
            $this->asegurarPeriodoVigente($convocatoria);

            if (Postulacion::query()->where('id_postulante', $persona)->where('id_oferta', $oferta->id_oferta)->exists()) {
                throw ValidationException::withMessages(['id_oferta' => ['Ya existe una postulación para esta oferta.']]);
            }

            $tipoMeritos = $this->tipoDocumentoMeritos();
            abort_unless($tipoMeritos, 409, 'El catálogo no tiene definido el tipo documental del formulario oficial de méritos.');
            $formularioMeritos = DocumentoPostulacion::query()
                ->where('id_postulante', $persona)
                ->where('id_convocatoria', $convocatoria->id_convocatoria)
                ->where('id_tipo_documento', $tipoMeritos->id_tipo_documento)
                ->exists();
            abort_unless($formularioMeritos, 409, 'Debe cargar el formulario oficial de méritos antes de postular.');

            $maximo = $convocatoria->max_postulaciones === null ? 4 : (int) $convocatoria->max_postulaciones;
            $cantidad = Postulacion::query()
                ->where('id_postulante', $persona)
                ->whereHas('oferta', fn (Builder $consulta) => $consulta->where('id_convocatoria', $convocatoria->id_convocatoria))
                ->where(fn (Builder $consulta) => $consulta->whereNull('estado_habilitacion')->orWhereRaw('LOWER(TRIM(estado_habilitacion)) <> ?', ['rechazado']))
                ->count();
            abort_if($cantidad >= $maximo, 409, 'Alcanzó el máximo de postulaciones para esta convocatoria.');

            $postulacion = Postulacion::query()->create([
                'id_postulante' => $persona,
                'id_oferta' => $oferta->id_oferta,
                'puntaje_meritos' => Postulacion::query()->where('id_postulante', $persona)
                    ->whereNotNull('puntaje_meritos')
                    ->whereHas('oferta', fn (Builder $consulta) => $consulta->where('id_convocatoria', $convocatoria->id_convocatoria))
                    ->value('puntaje_meritos'),
            ]);

            $especializacion = $oferta->ofertaCatedra()->exists() ? 'catedra' : 'sala de computo';
            $requisitos = $convocatoria->requisitos()->get()
                ->filter(fn (ConvocatoriaRequisito $requisito): bool => $this->requisitoAplica($requisito, $especializacion));

            foreach ($requisitos as $requisito) {
                $verificacion = VerificacionRequisito::query()->create([
                    'id_postulacion' => $postulacion->id_postulacion,
                    'id_convocatoria_requisito' => $requisito->id_convocatoria_requisito,
                ]);

                $documento = $this->documentoParaRequisito($persona, $convocatoria->id_convocatoria, $requisito);
                if ($documento) {
                    $verificacion->documentos()->syncWithoutDetaching([$documento->id_documento]);
                }
            }

            return $postulacion;
        });

        return (new PostulacionResource($postulacion->load([
            'oferta.convocatoria',
            'oferta.ofertaCatedra.materia',
            'oferta.ofertaSalaComputo.tipoLaboratorio',
        ])))->response()->setStatusCode(201);
    }

    public function expediente(Request $request, int $convocatoria)
    {
        Gate::authorize('privilege', ['Postulaciones', 'Listar']);
        $persona = $this->asegurarPostulante($request);
        $registro = Convocatoria::query()->findOrFail($convocatoria);
        $documentos = DocumentoPostulacion::query()
            ->where('id_postulante', $persona)
            ->where('id_convocatoria', $convocatoria)
            ->with('tipoDocumento')
            ->orderBy('id_tipo_documento')
            ->get();

        $postulaciones = Postulacion::query()
            ->where('id_postulante', $persona)
            ->whereHas('oferta', fn (Builder $consulta) => $consulta->where('id_convocatoria', $convocatoria))
            ->with(['oferta.ofertaCatedra', 'verificacionesRequisitos.requisitoConvocatoria', 'verificacionesRequisitos.documentos.tipoDocumento'])
            ->orderBy('id_postulacion')
            ->get();

        return response()->json(['data' => [
            'convocatoria' => [
                'id_convocatoria' => $registro->id_convocatoria,
                'numero' => $registro->numero,
                'gestion' => $registro->gestion,
                'fecha_inicio_evaluacion' => $registro->fecha_inicio_evaluacion,
            ],
            'tipos_documento' => TipoDocumento::query()->orderBy('nombre')->get(['id_tipo_documento', 'nombre', 'descripcion']),
            'documentos' => $documentos->map(fn (DocumentoPostulacion $documento): array => $this->datosDocumento($documento)),
            'postulaciones' => $postulaciones->map(fn (Postulacion $postulacion): array => [
                'id_postulacion' => $postulacion->id_postulacion,
                'oferta' => [
                    'tipo' => $postulacion->oferta?->ofertaCatedra ? 'Cátedra' : 'Sala de Cómputo',
                ],
                'requisitos' => $postulacion->verificacionesRequisitos->map(fn (VerificacionRequisito $verificacion): array => [
                    'id_verificacion' => $verificacion->id_verificacion,
                    'id_convocatoria_requisito' => $verificacion->id_convocatoria_requisito,
                    'nombre' => $verificacion->requisitoConvocatoria?->nombre,
                    'descripcion' => $verificacion->requisitoConvocatoria?->descripcion,
                    'tipo_acreditacion' => $verificacion->requisitoConvocatoria?->tipo_acreditacion,
                    'estado' => $verificacion->estado,
                    'observaciones' => $verificacion->observaciones,
                    'fecha_verificacion' => $verificacion->fecha_verificacion,
                    'fecha_limite_subsanacion' => $verificacion->estado === 'Observado' && $verificacion->fecha_verificacion
                        ? Carbon::parse($verificacion->fecha_verificacion)->addHours((int) config('auxiliatorias.subsanacion_horas', 48))
                        : null,
                    'documentos' => $verificacion->documentos->map(fn (DocumentoPostulacion $documento): array => $this->datosDocumento($documento)),
                ]),
            ]),
        ]]);
    }

    public function cargarDocumento(Request $request, int $convocatoria)
    {
        Gate::authorize('privilege', ['Postulaciones', 'Registrar']);
        $persona = $this->asegurarPostulante($request);
        $datos = $request->validate([
            'id_tipo_documento' => ['required', 'integer', 'exists:Tipo_Documento,id_tipo_documento'],
            'id_convocatoria_requisito' => ['nullable', 'integer', 'exists:Convocatoria_Requisito,id_convocatoria_requisito'],
            'archivo' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
        $registro = Convocatoria::query()->findOrFail($convocatoria);
        abort_unless(mb_strtolower(trim((string) $registro->estado)) === 'publicada', 409, 'Solo se pueden cargar documentos para una convocatoria publicada.');
        abort_if($registro->fecha_inicio_evaluacion && $registro->fecha_inicio_evaluacion <= now(), 409, 'La evaluación ya inició y los documentos están bloqueados.');
        $verificacionesDelRequisito = collect();
        if ($request->filled('id_convocatoria_requisito')) {
            ConvocatoriaRequisito::query()
                ->where('id_convocatoria', $convocatoria)
                ->findOrFail((int) $datos['id_convocatoria_requisito']);
            $verificacionesDelRequisito = VerificacionRequisito::query()
                ->where('id_convocatoria_requisito', $datos['id_convocatoria_requisito'])
                ->whereHas('postulacion', function (Builder $consulta) use ($persona, $convocatoria): void {
                    $consulta->where('id_postulante', $persona)
                        ->whereHas('oferta', fn (Builder $oferta) => $oferta->where('id_convocatoria', $convocatoria));
                })
                ->get();
            abort_if($verificacionesDelRequisito->isEmpty(), 422, 'El requisito no corresponde a una postulación propia de esta convocatoria.');
        }

        $archivo = $request->file('archivo');
        $rutaNueva = $archivo->store("expedientes/{$convocatoria}/{$persona}", 'local');
        abort_unless($rutaNueva, 500, 'No fue posible almacenar el documento.');

        $rutaAnterior = null;
        try {
            $documento = DB::transaction(function () use ($convocatoria, $persona, $datos, $rutaNueva, $verificacionesDelRequisito, &$rutaAnterior): DocumentoPostulacion {
                $convocatoriaBloqueada = Convocatoria::query()->lockForUpdate()->findOrFail($convocatoria);
                abort_unless(mb_strtolower(trim((string) $convocatoriaBloqueada->estado)) === 'publicada', 409, 'Solo se pueden cargar documentos para una convocatoria publicada.');
                abort_if($convocatoriaBloqueada->fecha_inicio_evaluacion && Carbon::parse($convocatoriaBloqueada->fecha_inicio_evaluacion)->isPast(), 409, 'La evaluación ya inició y los documentos están bloqueados.');
                $registro = DocumentoPostulacion::query()
                    ->where('id_postulante', $persona)
                    ->where('id_convocatoria', $convocatoria)
                    ->where('id_tipo_documento', $datos['id_tipo_documento'])
                    ->lockForUpdate()
                    ->first();

                if ($registro) {
                    $rutaAnterior = $registro->archivo;
                    $registro->forceFill(['archivo' => $rutaNueva, 'fecha_carga' => now()])->save();
                } else {
                    $registro = DocumentoPostulacion::query()->create([
                        'id_postulante' => $persona,
                        'id_convocatoria' => $convocatoria,
                        'id_tipo_documento' => $datos['id_tipo_documento'],
                        'archivo' => $rutaNueva,
                        'fecha_carga' => now(),
                    ]);
                }

                $tipo = TipoDocumento::query()->findOrFail($datos['id_tipo_documento']);
                if ($verificacionesDelRequisito->isNotEmpty()) {
                    foreach ($verificacionesDelRequisito as $verificacion) {
                        $verificacion->documentos()->syncWithoutDetaching([$registro->id_documento]);
                    }
                }
                $verificaciones = VerificacionRequisito::query()
                    ->whereHas('postulacion', function (Builder $consulta) use ($persona, $convocatoria): void {
                        $consulta->where('id_postulante', $persona)
                            ->whereHas('oferta', fn (Builder $oferta) => $oferta->where('id_convocatoria', $convocatoria));
                    })
                    ->with('requisitoConvocatoria')
                    ->get()
                    ->filter(fn (VerificacionRequisito $verificacion): bool => $this->normalizar(
                        $verificacion->requisitoConvocatoria?->tipo_acreditacion,
                    ) === $this->normalizar($tipo->nombre));

                foreach ($verificaciones as $verificacion) {
                    $verificacion->documentos()->syncWithoutDetaching([$registro->id_documento]);
                }

                return $registro->load('tipoDocumento');
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($rutaNueva);
            throw $error;
        }
        if ($rutaAnterior && $rutaAnterior !== $rutaNueva) {
            Storage::disk('local')->delete($rutaAnterior);
        }

        return response()->json(['data' => $this->datosDocumento($documento)], 201);
    }

    public function descargarDocumento(Request $request, int $documento): StreamedResponse
    {
        Gate::authorize('privilege', ['Postulaciones', 'Listar']);
        $persona = $this->asegurarPostulante($request);
        $registro = DocumentoPostulacion::query()
            ->where('id_postulante', $persona)
            ->findOrFail($documento);
        abort_unless(Storage::disk('local')->exists($registro->archivo), 404, 'El archivo no está disponible.');

        return Storage::disk('local')->download($registro->archivo, basename($registro->archivo));
    }

    private function datosOferta(OfertaAuxiliatura $oferta, bool $detalle = false, ?int $persona = null): array
    {
        $catedra = $oferta->ofertaCatedra !== null;
        $tipo = $catedra ? 'Cátedra' : 'Sala de Cómputo';
        $datos = [
            'id_oferta' => (int) $oferta->id_oferta,
            'id_convocatoria' => (int) $oferta->id_convocatoria,
            'numero_convocatoria' => $oferta->convocatoria?->numero,
            'gestion' => $oferta->convocatoria?->gestion,
            'max_postulaciones' => $oferta->convocatoria?->max_postulaciones === null
                ? 4
                : (int) $oferta->convocatoria->max_postulaciones,
            'tipo' => $tipo,
            'descripcion' => $oferta->ofertaCatedra?->materia?->nombre
                ?? $oferta->ofertaSalaComputo?->tipoLaboratorio?->nombre,
            'cantidad_plazas' => (int) $oferta->cantidad_plazas,
        ];

        if ($detalle) {
            $requisitos = $oferta->convocatoria?->requisitos ?? collect();
            $datos['requisitos'] = $requisitos
                ->filter(fn (ConvocatoriaRequisito $requisito): bool => $this->requisitoAplica($requisito, $catedra ? 'catedra' : 'sala de computo'))
                ->values()
                ->map(fn (ConvocatoriaRequisito $requisito): array => [
                    'id_convocatoria_requisito' => $requisito->id_convocatoria_requisito,
                    'nombre' => $requisito->nombre,
                    'descripcion' => $requisito->descripcion,
                    'tipo_acreditacion' => $requisito->tipo_acreditacion,
                ]);
            $datos['tipo_documento_meritos'] = $this->tipoDocumentoMeritos()?->only(['id_tipo_documento', 'nombre']);
            $tipoMeritos = $this->tipoDocumentoMeritos();
            $datos['formulario_meritos_cargado'] = $persona !== null && $tipoMeritos !== null
                ? DocumentoPostulacion::query()->where('id_postulante', $persona)
                    ->where('id_convocatoria', $oferta->id_convocatoria)
                    ->where('id_tipo_documento', $tipoMeritos->id_tipo_documento)->exists()
                : false;
            $datos['tipos_documento'] = TipoDocumento::query()->orderBy('nombre')
                ->get(['id_tipo_documento', 'nombre', 'descripcion']);
            $datos['documentos_cargados'] = $persona !== null
                ? DocumentoPostulacion::query()->where('id_postulante', $persona)
                    ->where('id_convocatoria', $oferta->id_convocatoria)
                    ->pluck('id_tipo_documento')
                : collect();
            $datos['postulaciones_vigentes'] = $persona !== null
                ? Postulacion::query()->where('id_postulante', $persona)
                    ->whereHas('oferta', fn (Builder $consulta) => $consulta->where('id_convocatoria', $oferta->id_convocatoria))
                    ->where(fn (Builder $consulta) => $consulta->whereNull('estado_habilitacion')->orWhereRaw('LOWER(TRIM(estado_habilitacion)) <> ?', ['rechazado']))
                    ->count()
                : 0;
        }

        return $datos;
    }

    private function datosDocumento(DocumentoPostulacion $documento): array
    {
        return [
            'id_documento' => $documento->id_documento,
            'id_tipo_documento' => $documento->id_tipo_documento,
            'tipo' => $documento->tipoDocumento?->nombre,
            'descripcion' => $documento->tipoDocumento?->descripcion,
            'fecha_carga' => $documento->fecha_carga,
        ];
    }

    private function consultaConvocatoriaAbierta(Builder $consulta): void
    {
        $consulta->whereRaw('LOWER(TRIM(estado)) = ?', ['publicada'])
            ->where(fn (Builder $query) => $query->whereNull('fecha_apertura')->orWhere('fecha_apertura', '<=', now()))
            ->where(fn (Builder $query) => $query->whereNull('fecha_cierre')->orWhere('fecha_cierre', '>=', now()));
    }

    private function asegurarPeriodoVigente(Convocatoria $convocatoria): void
    {
        abort_unless(mb_strtolower(trim((string) $convocatoria->estado)) === 'publicada', 409, 'La convocatoria no está abierta a postulaciones.');
        abort_if($convocatoria->fecha_apertura && Carbon::parse($convocatoria->fecha_apertura)->isFuture(), 409, 'La convocatoria aún no está abierta.');
        abort_if($convocatoria->fecha_cierre && Carbon::parse($convocatoria->fecha_cierre)->isPast(), 409, 'El periodo de postulación ha finalizado.');
    }

    private function asegurarPostulante(Request $request): int
    {
        $persona = (int) $request->user()->id_persona;
        abort_unless(Postulante::query()->where('id_persona', $persona)->exists(), 403, 'Esta operación requiere una cuenta de postulante.');

        return $persona;
    }

    private function tipoDocumentoMeritos(): ?TipoDocumento
    {
        return TipoDocumento::query()->orderBy('id_tipo_documento')->get()
            ->first(fn (TipoDocumento $tipo): bool => Str::contains($this->normalizar($tipo->nombre), 'merit'));
    }

    private function requisitoAplica(ConvocatoriaRequisito $requisito, string $especializacion): bool
    {
        $aplicacion = Str::ascii(mb_strtolower(trim((string) $requisito->tipo_aplicacion)));

        return $aplicacion === 'general' || $aplicacion === $especializacion;
    }

    private function documentoParaRequisito(int $persona, int $convocatoria, ConvocatoriaRequisito $requisito): ?DocumentoPostulacion
    {
        $acreditacion = $this->normalizar($requisito->tipo_acreditacion);
        if ($acreditacion === '') {
            return null;
        }

        return DocumentoPostulacion::query()
            ->where('id_postulante', $persona)
            ->where('id_convocatoria', $convocatoria)
            ->with('tipoDocumento')
            ->get()
            ->first(fn (DocumentoPostulacion $documento): bool => $this->normalizar(
                $documento->tipoDocumento?->nombre,
            ) === $acreditacion);
    }

    private function normalizar(?string $valor): string
    {
        return Str::ascii(mb_strtolower(trim((string) $valor)));
    }
}
