<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegistrarConvocatoriaRequest;
use App\Models\Convocatoria;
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
        Gate::authorize('privilege', ['Convocatorias', 'Consultar']);

        return Convocatoria::query()->findOrFail($id);
    }

    public function registrar(RegistrarConvocatoriaRequest $request)
    {
        $datos = $request->validated();
        $datos['max_postulaciones'] ??= 4;

        return response()->json(['data' => Convocatoria::query()->create($datos)], 201);
    }
}
