<?php

namespace App\Http\Controllers;

use App\Services\ReportesCu8Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReportesCu8Controller extends Controller
{
    public function permisos(Request $request)
    {
        return response()->json(['data' => [
            'listar' => Gate::forUser($request->user())->allows('privilege', ['Reportes', 'Listar']),
        ]]);
    }

    public function consultar(Request $request, ReportesCu8Service $service)
    {
        Gate::authorize('privilege', ['Reportes', 'Listar']);
        $filters = $request->validate([
            'convocatoria' => ['nullable', 'integer', 'min:1', 'exists:Convocatoria,id_convocatoria'],
            'tipo' => ['nullable', 'in:Catedra,Sala de Computo'],
            'oferta' => ['nullable', 'integer', 'min:1', 'exists:Oferta_auxiliatura,id_oferta'],
        ]);

        return response()->json(['data' => $service->generar($filters)]);
    }
}
