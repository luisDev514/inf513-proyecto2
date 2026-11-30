<?php

namespace App\Http\Controllers;

use App\Http\Requests\EditarCarreraRequest;
use App\Http\Requests\RegistrarCarreraRequest;
use App\Models\Carrera;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class GestionCarrerasController extends Controller
{
    public function permisos(Request $request)
    {
        $usuario = $request->user();

        return response()->json(['data' => [
            'listar' => Gate::forUser($usuario)->allows('privilege', ['Carreras', 'Listar']),
            'registrar' => Gate::forUser($usuario)->allows('privilege', ['Carreras', 'Registrar']),
            'editar' => Gate::forUser($usuario)->allows('privilege', ['Carreras', 'Editar']),
        ]]);
    }

    public function listar()
    {
        Gate::authorize('privilege', ['Carreras', 'Listar']);

        return Carrera::query()->orderBy('nombre')->paginate(20);
    }

    public function registrar(RegistrarCarreraRequest $request)
    {
        return response()->json(['data' => Carrera::query()->create($request->validated())], 201);
    }

    public function editar(EditarCarreraRequest $request, int $carrera)
    {
        $registro = Carrera::query()->findOrFail($carrera);
        $registro->update($request->validated());

        return response()->json(['data' => $registro->refresh()]);
    }
}
