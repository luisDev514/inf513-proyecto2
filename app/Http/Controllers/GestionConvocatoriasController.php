<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegistrarConvocatoriaRequest;
use App\Models\Convocatoria;
use App\Models\Postulacion;
use Illuminate\Http\Request;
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
        abort_if(in_array(mb_strtolower((string) $convocatoria->estado), ['publicada', 'cancelada'], true), 409,
            'No se puede editar una convocatoria publicada o cancelada.');
        abort_if(Postulacion::query()->whereHas('oferta', fn ($query) => $query->where('id_convocatoria', $id))->exists(), 409,
            'No se puede editar una convocatoria con postulaciones existentes.');
        $convocatoria->update($datos);

        return response()->json(['data' => $convocatoria->refresh()]);
    }
}
