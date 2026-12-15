<?php

namespace App\Http\Controllers;

use App\Services\AutorizacionRolPrivilegio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PermisosNavegacionController extends Controller
{
    public function __invoke(Request $request, AutorizacionRolPrivilegio $autorizacion): JsonResponse
    {
        $usuario = $request->user();

        return response()->json(['data' => [
            'privilegios' => $autorizacion->matriz($usuario),
            'es_docente' => DB::table('Docente')->where('id_persona', $usuario->id_persona)->exists(),
        ]]);
    }
}
