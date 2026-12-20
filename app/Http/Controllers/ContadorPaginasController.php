<?php

namespace App\Http\Controllers;

use App\Models\Pagina;
use App\Services\RegistroActividad;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ContadorPaginasController extends Controller
{
    public function mostrar(Request $request, RegistroActividad $registro): JsonResponse
    {
        $data = $request->validate([
            'ruta_base' => ['required', 'string', 'max:255', Rule::in(config('paginas.rutas'))],
        ]);
        $ruta = $data['ruta_base'];
        $clave = 'visita_registrada:'.sha1($ruta);

        $pagina = DB::transaction(function () use ($request, $ruta, $clave): Pagina {
            Pagina::query()->insertOrIgnore(['ruta_base' => $ruta, 'total_visitas' => 0]);

            if (! $request->session()->has($clave)) {
                Pagina::query()->whereKey($ruta)->increment('total_visitas');
                $request->session()->put($clave, true);
            }

            return Pagina::query()->findOrFail($ruta);
        });

        $registro->registrar($request, 'Consulta', 'Exito', null, null, $ruta);

        return response()->json(['ruta_base' => $ruta, 'total_visitas' => $pagina->total_visitas]);
    }
}
