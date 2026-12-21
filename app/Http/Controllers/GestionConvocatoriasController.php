<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegistrarConvocatoriaRequest;
use App\Models\Convocatoria;
use App\Models\Postulacion;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class GestionConvocatoriasController extends Controller
{
    public function permisos(Request $request)
    {
        $usuario = $request->user();

        return response()->json(['data' => [
            'listar' => Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Listar']),
            'consultar' => Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Consultar']),
            'registrar' => Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Registrar']),
            'editar' => Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Editar']),
            'publicar' => Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Publicar']),
        ]]);
    }

    public function listar()
    {
        Gate::authorize('privilege', ['Convocatorias', 'Listar']);

        return Convocatoria::query()->orderByDesc('gestion')->orderByDesc('numero')->paginate(20);
    }

    public function consultar(int $id)
    {
        $usuario = request()->user();
        abort_unless(
            Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Consultar'])
                || Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Editar']),
            403,
        );

        return Convocatoria::query()->findOrFail($id);
    }

    public function registrar(RegistrarConvocatoriaRequest $request)
    {
        $datos = $request->validated();
        $datos['max_postulaciones'] ??= 4;

        return response()->json(['data' => Convocatoria::query()->create($datos)], 201);
    }

    public function editar(Request $request, int $id)
    {
        Gate::authorize('privilege', ['Convocatorias', 'Editar']);
        $datos = $request->validate([
            'numero' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'gestion' => ['required', 'integer', 'min:1', 'max:32767'],
            'fecha_apertura' => ['nullable', 'date'],
            'fecha_cierre' => ['nullable', 'date', 'after:fecha_apertura'],
            'fecha_inicio_evaluacion' => ['nullable', 'date', 'after_or_equal:fecha_cierre'],
            'fecha_publicacion_resultados' => ['nullable', 'date'],
            'fecha_finalizacion' => ['nullable', 'date'],
            'max_postulaciones' => ['nullable', 'integer', 'min:1', 'max:32767'],
        ]);
        $convocatoria = Convocatoria::query()->findOrFail($id);
        abort_if(in_array(mb_strtolower((string) $convocatoria->estado), ['publicada', 'en evaluación', 'finalizada', 'cancelada'], true), 409,
            'No se puede editar una convocatoria publicada, en evaluación, finalizada o cancelada.');
        abort_if(Postulacion::query()->whereHas('oferta', fn ($query) => $query->where('id_convocatoria', $id))->exists(), 409,
            'No se puede editar una convocatoria con postulaciones existentes.');
        $convocatoria->update($datos);

        return response()->json(['data' => $convocatoria->refresh()]);
    }

    public function iniciarEvaluacion(int $id)
    {
        Gate::authorize('privilege', ['Convocatorias', 'Publicar']);

        $convocatoria = DB::transaction(function () use ($id): Convocatoria {
            $registro = Convocatoria::query()->lockForUpdate()->findOrFail($id);
            abort_unless(mb_strtolower(trim((string) $registro->estado)) === 'publicada', 409,
                'Solo se puede iniciar la evaluación de una convocatoria publicada.');
            abort_if($registro->fecha_publicacion_resultados || $registro->fecha_finalizacion, 409,
                'El proceso ya fue publicado o finalizado.');
            abort_unless($registro->fecha_cierre && Carbon::parse($registro->fecha_cierre)->lte(now()), 409,
                'El periodo de postulación todavía no ha concluido.');
            abort_unless($registro->fecha_inicio_evaluacion && Carbon::parse($registro->fecha_inicio_evaluacion)->lte(now()), 409,
                'La fecha de inicio de evaluación todavía no ha llegado o no fue configurada.');

            abort_unless(DB::table('Oferta_auxiliatura')->where('id_convocatoria', $id)->exists(), 409,
                'La convocatoria no tiene ofertas para evaluar.');
            $unidadesSinEvaluador = DB::table('Oferta_auxiliatura as o')
                ->where('o.id_convocatoria', $id)
                ->where(function ($query): void {
                    $query->where(function ($catedra): void {
                        $catedra->whereExists(fn ($q) => $q->selectRaw('1')->from('Oferta_Catedra as oc')->whereColumn('oc.id_oferta', 'o.id_oferta'))
                            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('Asignacion_Evaluador as ae')->whereColumn('ae.id_oferta', 'o.id_oferta')->whereNull('ae.id_area_oferta'));
                    })->orWhereExists(fn ($q) => $q->selectRaw('1')->from('Area_Oferta as ao')->whereColumn('ao.id_oferta', 'o.id_oferta')
                        ->whereNotExists(fn ($asignacion) => $asignacion->selectRaw('1')->from('Asignacion_Evaluador as ae')
                            ->whereColumn('ae.id_oferta', 'ao.id_oferta')->whereColumn('ae.id_area_oferta', 'ao.id_area_oferta')));
                })->exists();
            abort_unless(! $unidadesSinEvaluador, 409,
                'Asigne evaluadores a todas las ofertas y áreas antes de iniciar la evaluación.');

            $registro->forceFill(['estado' => 'En evaluación'])->save();

            return $registro->refresh();
        });

        return response()->json(['data' => $convocatoria]);
    }

    public function cancelar(int $id)
    {
        Gate::authorize('privilege', ['Convocatorias', 'Publicar']);

        $convocatoria = DB::transaction(function () use ($id): Convocatoria {
            $registro = Convocatoria::query()->lockForUpdate()->findOrFail($id);
            abort_unless(mb_strtolower(trim((string) $registro->estado)) === 'publicada', 409,
                'Solo se puede cancelar una convocatoria publicada que todavía no inició evaluación.');
            abort_if($registro->fecha_publicacion_resultados || $registro->fecha_finalizacion, 409,
                'No se puede cancelar un proceso publicado o finalizado.');
            abort_if($registro->fecha_inicio_evaluacion
                && Carbon::parse($registro->fecha_inicio_evaluacion)->lte(now()), 409,
                'La fecha de inicio de evaluación ya llegó.');

            $tieneEvaluaciones = DB::table('Evaluacion as e')
                ->join('Postulacion as p', 'p.id_postulacion', '=', 'e.id_postulacion')
                ->join('Oferta_auxiliatura as o', 'o.id_oferta', '=', 'p.id_oferta')
                ->where('o.id_convocatoria', $id)
                ->exists();
            abort_if($tieneEvaluaciones, 409, 'No se puede cancelar una convocatoria con evaluaciones registradas.');

            $registro->forceFill(['estado' => 'Cancelada'])->save();

            return $registro->refresh();
        });

        return response()->json(['data' => $convocatoria]);
    }
}
