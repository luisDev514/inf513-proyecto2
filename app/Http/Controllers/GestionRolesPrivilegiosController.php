<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class GestionRolesPrivilegiosController extends Controller
{
    public function permisos(Request $request): array
    {
        $user = $request->user();

        return ['data' => [
            'listar' => Gate::forUser($user)->allows('privilege', ['Roles', 'Listar']),
            'editar' => Gate::forUser($user)->allows('privilege', ['Roles', 'Editar']),
        ]];
    }

    public function roles()
    {
        Gate::authorize('privilege', ['Roles', 'Listar']);

        return response()->json(['data' => DB::table('Rol')->orderBy('nombre')->get(['id_rol', 'nombre', 'descripcion'])]);
    }

    public function matriz(Request $request, int $rol)
    {
        Gate::authorize('privilege', ['Roles', 'Listar']);
        abort_unless(DB::table('Rol')->where('id_rol', $rol)->exists(), 404);
        $asignados = DB::table('Rol_Privilegio')->where('id_rol', $rol)->pluck('id_privilegio');
        $delegables = DB::table('Rol_Privilegio as rp')->join('Privilegio as p', 'p.id_privilegio', '=', 'rp.id_privilegio')
            ->where('rp.id_rol', $request->user()->id_rol)->where('p.efecto', 'Allow')->pluck('rp.id_privilegio');

        return response()->json(['data' => [
            'rol' => DB::table('Rol')->where('id_rol', $rol)->first(['id_rol', 'nombre', 'descripcion']),
            'privilegios' => DB::table('Privilegio as p')
                ->join('Funcionalidad as f', 'f.id_funcionalidad', '=', 'p.id_funcionalidad')
                ->join('Accion as a', 'a.id_accion', '=', 'p.id_accion')
                ->orderBy('f.nombre')->orderBy('a.nombre')->orderBy('p.efecto')
                ->get(['p.id_privilegio', 'f.nombre as funcionalidad', 'a.nombre as accion', 'p.efecto'])
                ->map(fn ($item) => [...(array) $item,
                    'asignado' => $asignados->contains($item->id_privilegio),
                    'delegable' => $delegables->contains($item->id_privilegio),
                ]),
        ]]);
    }

    public function guardar(Request $request, int $rol)
    {
        Gate::authorize('privilege', ['Roles', 'Editar']);
        abort_unless(DB::table('Rol')->where('id_rol', $rol)->exists(), 404);
        abort_if((int) $request->user()->id_rol === $rol, 409, 'No se puede modificar el rol de la sesión administrativa actual.');
        $datos = $request->validate(['privilegios' => ['present', 'array'], 'privilegios.*' => ['integer', 'distinct', 'exists:Privilegio,id_privilegio']]);

        DB::transaction(function () use ($request, $rol, $datos): void {
            $actuales = DB::table('Rol_Privilegio')->where('id_rol', $rol)->pluck('id_privilegio')->all();
            $autorizados = DB::table('Rol_Privilegio as rp')->join('Privilegio as p', 'p.id_privilegio', '=', 'rp.id_privilegio')
                ->where('rp.id_rol', $request->user()->id_rol)->where('p.efecto', 'Allow')->pluck('rp.id_privilegio')->all();
            $seleccionados = array_map('intval', $datos['privilegios']);
            if (array_diff($seleccionados, array_merge($actuales, $autorizados)) !== []) {
                throw ValidationException::withMessages(['privilegios' => ['No puede delegar privilegios que su propio rol no posee.']]);
            }
            DB::table('Rol_Privilegio')->where('id_rol', $rol)->whereNotIn('id_privilegio', $seleccionados)->delete();
            foreach (array_diff($seleccionados, $actuales) as $id) {
                DB::table('Rol_Privilegio')->insert(['id_rol' => $rol, 'id_privilegio' => $id]);
            }
        });

        return $this->matriz($request, $rol);
    }
}
