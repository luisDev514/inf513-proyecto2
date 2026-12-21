<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarOfertaRequest;
use App\Models\AreaConocimiento;
use App\Models\AreaOferta;
use App\Models\Convocatoria;
use App\Models\Materia;
use App\Models\OfertaAuxiliatura;
use App\Models\TipoLaboratorio;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class GestionOfertasController extends Controller
{
    public function permisos(int $convocatoria): array
    {
        $registro = Convocatoria::query()->findOrFail($convocatoria);
        $publicada = $this->estaPublicada($registro);
        $usuario = request()->user();

        return [
            'data' => [
                'listar' => Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Listar']),
                'consultar' => Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Consultar']),
                'registrar' => ! $publicada && Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Registrar']),
                'editar' => ! $publicada && Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Editar']),
                'configurable' => ! $publicada,
                'estado_convocatoria' => $registro->estado,
                'numero_convocatoria' => $registro->numero,
                'gestion_convocatoria' => $registro->gestion,
            ],
        ];
    }

    public function listar(int $convocatoria)
    {
        Gate::authorize('privilege', ['Convocatorias', 'Listar']);
        Convocatoria::query()->findOrFail($convocatoria);

        $ofertas = OfertaAuxiliatura::query()
            ->where('id_convocatoria', $convocatoria)
            ->with([
                'ofertaCatedra.materia',
                'ofertaSalaComputo.tipoLaboratorio',
                'ofertaSalaComputo.areas.areaConocimiento',
            ])
            ->orderBy('id_oferta')
            ->get();

        return response()->json(['data' => $ofertas->map(fn (OfertaAuxiliatura $oferta): array => $this->representar($oferta))]);
    }

    public function opciones(int $convocatoria)
    {
        $usuario = request()->user();
        abort_unless(
            Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Registrar'])
                || Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Editar']),
            403,
        );
        $registro = Convocatoria::query()->findOrFail($convocatoria);
        $this->asegurarConfigurable($registro);

        return response()->json(['data' => [
            'materias' => Materia::query()->orderBy('nombre')->get(['id_materia', 'codigo', 'nombre']),
            'tipos_laboratorio' => TipoLaboratorio::query()->orderBy('nombre')->get(['id_tipo_laboratorio', 'nombre']),
            'areas_conocimiento' => AreaConocimiento::query()->orderBy('nombre')->get(['id_area_conocimiento', 'nombre']),
        ]]);
    }

    public function consultar(int $convocatoria, int $oferta)
    {
        Gate::authorize('privilege', ['Convocatorias', 'Consultar']);

        $registro = Convocatoria::query()->findOrFail($convocatoria);
        $ofertaRegistro = $this->buscarOferta($registro, $oferta);

        return response()->json(['data' => $this->representar($ofertaRegistro)]);
    }

    public function registrar(GuardarOfertaRequest $request, int $convocatoria)
    {
        $datos = $request->validated();

        $oferta = DB::transaction(function () use ($datos, $convocatoria): OfertaAuxiliatura {
            $registro = Convocatoria::query()->lockForUpdate()->findOrFail($convocatoria);
            $this->asegurarConfigurable($registro);
            $oferta = OfertaAuxiliatura::query()->create([
                'id_convocatoria' => $registro->id_convocatoria,
                'cantidad_plazas' => (int) $datos['cantidad_plazas'],
            ]);

            if ($datos['tipo'] === 'Catedra') {
                $oferta->ofertaCatedra()->create([
                    'id_materia' => (int) $datos['id_materia'],
                ]);
            } else {
                $sala = $oferta->ofertaSalaComputo()->create([
                    'id_tipo_laboratorio' => (int) $datos['id_tipo_laboratorio'],
                ]);

                foreach ($datos['areas'] as $area) {
                    $sala->areas()->create([
                        'id_area_conocimiento' => (int) $area['id_area_conocimiento'],
                        'ponderacion' => $area['ponderacion'],
                    ]);
                }
            }

            return $oferta;
        });

        return response()->json([
            'data' => $this->representar($oferta->fresh([
                'ofertaCatedra.materia',
                'ofertaSalaComputo.tipoLaboratorio',
                'ofertaSalaComputo.areas.areaConocimiento',
            ])),
        ], 201);
    }

    public function editar(GuardarOfertaRequest $request, int $convocatoria, int $oferta)
    {
        $datos = $request->validated();

        $ofertaRegistro = DB::transaction(function () use ($datos, $convocatoria, $oferta): OfertaAuxiliatura {
            $registro = Convocatoria::query()->lockForUpdate()->findOrFail($convocatoria);
            $this->asegurarConfigurable($registro);
            $ofertaRegistro = $this->buscarOferta($registro, $oferta);
            $modalidad = $this->modalidad($ofertaRegistro);

            if ($datos['tipo'] !== $modalidad) {
                throw ValidationException::withMessages([
                    'tipo' => ['La modalidad de una oferta existente no se puede cambiar.'],
                ]);
            }

            $ofertaRegistro->forceFill([
                'cantidad_plazas' => (int) $datos['cantidad_plazas'],
            ])->save();

            if ($modalidad === 'Catedra') {
                $ofertaRegistro->ofertaCatedra()->update([
                    'id_materia' => (int) $datos['id_materia'],
                ]);

                return $ofertaRegistro;
            }

            $sala = $ofertaRegistro->ofertaSalaComputo()->firstOrFail();
            $sala->update(['id_tipo_laboratorio' => (int) $datos['id_tipo_laboratorio']]);
            $this->sincronizarAreas($sala->areas(), $datos['areas']);

            return $ofertaRegistro;
        });

        return response()->json([
            'data' => $this->representar($ofertaRegistro->fresh([
                'ofertaCatedra.materia',
                'ofertaSalaComputo.tipoLaboratorio',
                'ofertaSalaComputo.areas.areaConocimiento',
            ])),
        ]);
    }

    private function buscarOferta(Convocatoria $convocatoria, int $id): OfertaAuxiliatura
    {
        return OfertaAuxiliatura::query()
            ->where('id_convocatoria', $convocatoria->id_convocatoria)
            ->with([
                'ofertaCatedra.materia',
                'ofertaSalaComputo.tipoLaboratorio',
                'ofertaSalaComputo.areas.areaConocimiento',
            ])
            ->findOrFail($id);
    }

    private function representar(OfertaAuxiliatura $oferta): array
    {
        $modalidad = $this->modalidad($oferta);
        $respuesta = [
            'id_oferta' => (int) $oferta->id_oferta,
            'id_convocatoria' => (int) $oferta->id_convocatoria,
            'cantidad_plazas' => (int) $oferta->cantidad_plazas,
            'tipo' => $modalidad,
        ];

        if ($modalidad === 'Catedra') {
            $materia = $oferta->ofertaCatedra?->materia;
            $respuesta['materia'] = $materia === null ? null : [
                'id_materia' => (int) $materia->id_materia,
                'codigo' => $materia->codigo,
                'nombre' => $materia->nombre,
            ];
        } else {
            $sala = $oferta->ofertaSalaComputo;
            $tipo = $sala?->tipoLaboratorio;
            $respuesta['tipo_laboratorio'] = $tipo === null ? null : [
                'id_tipo_laboratorio' => (int) $tipo->id_tipo_laboratorio,
                'nombre' => $tipo->nombre,
            ];
            $respuesta['areas'] = $sala?->areas->map(fn (AreaOferta $area): array => [
                'id_area_oferta' => (int) $area->id_area_oferta,
                'id_area_conocimiento' => (int) $area->id_area_conocimiento,
                'nombre' => $area->areaConocimiento?->nombre,
                'ponderacion' => (float) $area->ponderacion,
            ])->values() ?? [];
        }

        return $respuesta;
    }

    private function modalidad(OfertaAuxiliatura $oferta): string
    {
        $esCatedra = $oferta->ofertaCatedra !== null;
        $esSalaComputo = $oferta->ofertaSalaComputo !== null;

        abort_if($esCatedra === $esSalaComputo, 409, 'La oferta no tiene exactamente una modalidad válida.');

        return $esCatedra ? 'Catedra' : 'SalaComputo';
    }

    private function sincronizarAreas(HasMany $areasActuales, array $areasNuevas): void
    {
        $actuales = $areasActuales->get();
        $idAreasSolicitadas = collect($areasNuevas)
            ->pluck('id_area_conocimiento')
            ->map(fn (int|string $id): int => (int) $id)
            ->all();
        $eliminadas = $actuales->whereNotIn('id_area_conocimiento', $idAreasSolicitadas);
        $idAsignacionesEnUso = $eliminadas->pluck('id_area_oferta');

        if ($idAsignacionesEnUso->isNotEmpty()
            && DB::table('Asignacion_Evaluador')->whereIn('id_area_oferta', $idAsignacionesEnUso)->exists()) {
            abort(409, 'No se puede quitar un área que ya tiene una asignación de evaluador.');
        }

        foreach ($areasNuevas as $areaNueva) {
            $areaExistente = $actuales->firstWhere('id_area_conocimiento', (int) $areaNueva['id_area_conocimiento']);
            $atributos = [
                'id_area_conocimiento' => (int) $areaNueva['id_area_conocimiento'],
                'ponderacion' => $areaNueva['ponderacion'],
            ];

            if ($areaExistente === null) {
                $areasActuales->create($atributos);
            } else {
                $areaExistente->forceFill($atributos)->save();
            }
        }

        foreach ($eliminadas as $areaEliminada) {
            $areaEliminada->delete();
        }
    }

    private function asegurarConfigurable(Convocatoria $convocatoria): void
    {
        abort_if($this->estaPublicada($convocatoria), 409, 'La convocatoria publicada ya no permite modificar su configuración crítica.');
    }

    private function estaPublicada(Convocatoria $convocatoria): bool
    {
        return in_array(mb_strtolower(trim((string) $convocatoria->estado)),
            ['publicada', 'en evaluación', 'finalizada', 'cancelada'], true);
    }
}
