<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarRequisitoConvocatoriaRequest;
use App\Models\Convocatoria;
use App\Models\ConvocatoriaRequisito;
use App\Models\Requisito;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class GestionRequisitosConvocatoriaController extends Controller
{
    public function permisos(Request $request, int $convocatoria): array
    {
        $registro = Convocatoria::query()->findOrFail($convocatoria);
        $configurable = ! $this->estaPublicada($registro);
        $usuario = $request->user();

        return [
            'data' => [
                'listar' => Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Listar']),
                'consultar' => Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Consultar']),
                'registrar' => $configurable && Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Registrar']),
                'editar' => $configurable && Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Editar']),
                'configurable' => $configurable,
                'numero_convocatoria' => $registro->numero,
                'gestion_convocatoria' => $registro->gestion,
            ],
        ];
    }

    public function listar(int $convocatoria)
    {
        Gate::authorize('privilege', ['Convocatorias', 'Listar']);
        Convocatoria::query()->findOrFail($convocatoria);

        $requisitos = ConvocatoriaRequisito::query()
            ->where('id_convocatoria', $convocatoria)
            ->orderBy('id_convocatoria_requisito')
            ->get();

        return response()->json(['data' => $requisitos]);
    }

    public function opciones(int $convocatoria)
    {
        Gate::authorize('privilege', ['Convocatorias', 'Registrar']);
        $registro = Convocatoria::query()->findOrFail($convocatoria);
        $this->asegurarConfigurable($registro);

        $requisitos = Requisito::query()
            ->whereNotExists(function ($query) use ($convocatoria): void {
                $query->selectRaw('1')
                    ->from('Convocatoria_Requisito')
                    ->whereColumn('Convocatoria_Requisito.id_requisito', 'Requisito.id_requisito')
                    ->where('Convocatoria_Requisito.id_convocatoria', $convocatoria);
            })
            ->orderBy('nombre')
            ->get();

        return response()->json(['data' => $requisitos]);
    }

    public function consultar(int $convocatoria, int $requisito)
    {
        Gate::authorize('privilege', ['Convocatorias', 'Consultar']);
        Convocatoria::query()->findOrFail($convocatoria);

        $registro = $this->buscarRequisito($convocatoria, $requisito);

        return response()->json(['data' => $registro]);
    }

    public function registrar(GuardarRequisitoConvocatoriaRequest $request, int $convocatoria)
    {
        $datos = $request->validated();

        $registro = DB::transaction(function () use ($datos, $convocatoria): ConvocatoriaRequisito {
            $convocatoriaRegistro = Convocatoria::query()
                ->lockForUpdate()
                ->findOrFail($convocatoria);
            $this->asegurarConfigurable($convocatoriaRegistro);

            $definicion = isset($datos['id_requisito'])
                ? Requisito::query()->findOrFail($datos['id_requisito'])
                : Requisito::query()->firstOrCreate($datos);
            $yaIncluido = ConvocatoriaRequisito::query()
                ->where('id_convocatoria', $convocatoria)
                ->where('id_requisito', $definicion->id_requisito)
                ->exists();

            if ($yaIncluido) {
                throw ValidationException::withMessages([
                    'nombre' => ['Esta definición ya está incluida en la convocatoria.'],
                ]);
            }

            return ConvocatoriaRequisito::query()->create([
                'id_convocatoria' => $convocatoriaRegistro->id_convocatoria,
                'id_requisito' => $definicion->id_requisito,
                'nombre' => $datos['nombre'] ?? null,
                'descripcion' => $datos['descripcion'] ?? null,
                'tipo_aplicacion' => $datos['tipo_aplicacion'],
                'tipo_acreditacion' => $datos['tipo_acreditacion'] ?? null,
            ]);
        });

        return response()->json(['data' => $registro], 201);
    }

    public function editar(
        GuardarRequisitoConvocatoriaRequest $request,
        int $convocatoria,
        int $requisito,
    ) {
        $datos = $request->validated();

        $registro = DB::transaction(function () use ($datos, $convocatoria, $requisito): ConvocatoriaRequisito {
            $convocatoriaRegistro = Convocatoria::query()
                ->lockForUpdate()
                ->findOrFail($convocatoria);
            $this->asegurarConfigurable($convocatoriaRegistro);

            $registro = $this->buscarRequisito($convocatoria, $requisito);
            $registro->forceFill([
                'nombre' => $datos['nombre'] ?? null,
                'descripcion' => $datos['descripcion'] ?? null,
                'tipo_aplicacion' => $datos['tipo_aplicacion'],
                'tipo_acreditacion' => $datos['tipo_acreditacion'] ?? null,
            ])->save();

            return $registro->refresh();
        });

        return response()->json(['data' => $registro]);
    }

    private function buscarRequisito(int $convocatoria, int $requisito): ConvocatoriaRequisito
    {
        return ConvocatoriaRequisito::query()
            ->where('id_convocatoria', $convocatoria)
            ->where('id_convocatoria_requisito', $requisito)
            ->firstOrFail();
    }

    private function asegurarConfigurable(Convocatoria $convocatoria): void
    {
        abort_if(
            $this->estaPublicada($convocatoria),
            409,
            'La convocatoria publicada ya no permite modificar su configuración crítica.',
        );
    }

    private function estaPublicada(Convocatoria $convocatoria): bool
    {
        return in_array(mb_strtolower(trim((string) $convocatoria->estado)),
            ['publicada', 'en evaluación', 'finalizada', 'cancelada'], true);
    }
}
