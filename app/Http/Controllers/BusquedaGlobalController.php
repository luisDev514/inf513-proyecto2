<?php

namespace App\Http\Controllers;

use App\Services\BusquedaGlobalService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BusquedaGlobalController extends Controller
{
    public function buscar(Request $request, BusquedaGlobalService $busqueda)
    {
        $entrada = $request->query('q', '');
        $consulta = is_string($entrada)
            ? trim(preg_replace('/\s+/u', ' ', $entrada) ?? '')
            : $entrada;
        $request->merge(['q' => $consulta]);
        $datos = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
            'tipo' => ['nullable', 'string', Rule::in(BusquedaGlobalService::tipos())],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        return response()->json($busqueda->buscar(
            $request->user(),
            $datos['q'],
            $datos['tipo'] ?? null,
            (int) ($datos['page'] ?? 1),
        ));
    }
}
