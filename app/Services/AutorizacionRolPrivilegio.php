<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class AutorizacionRolPrivilegio
{
    /** @return array<string, array<string, bool>> */
    public function matriz(User $usuario): array
    {
        $efectos = DB::table('Rol_Privilegio as rp')
            ->join('Privilegio as p', 'p.id_privilegio', '=', 'rp.id_privilegio')
            ->join('Funcionalidad as f', 'f.id_funcionalidad', '=', 'p.id_funcionalidad')
            ->join('Accion as a', 'a.id_accion', '=', 'p.id_accion')
            ->where('rp.id_rol', $usuario->id_rol)
            ->get(['f.nombre as funcionalidad', 'a.nombre as accion', 'p.efecto']);

        $resultado = [];
        foreach ($efectos as $privilegio) {
            $funcionalidad = (string) $privilegio->funcionalidad;
            $accion = (string) $privilegio->accion;
            $esDenegado = strcasecmp((string) $privilegio->efecto, 'Deny') === 0;
            $esPermitido = strcasecmp((string) $privilegio->efecto, 'Allow') === 0;
            if ($esDenegado) {
                $resultado[$funcionalidad][$accion] = false;
            } elseif ($esPermitido && ! array_key_exists($accion, $resultado[$funcionalidad] ?? [])) {
                $resultado[$funcionalidad][$accion] = true;
            }
        }

        return $resultado;
    }

    public function permite(User $usuario, string $funcionalidad, string $accion): bool
    {
        $effects = DB::table('Rol_Privilegio as rp')
            ->join('Privilegio as p', 'p.id_privilegio', '=', 'rp.id_privilegio')
            ->join('Funcionalidad as f', 'f.id_funcionalidad', '=', 'p.id_funcionalidad')
            ->join('Accion as a', 'a.id_accion', '=', 'p.id_accion')
            ->where('rp.id_rol', $usuario->id_rol)
            ->where('f.nombre', $funcionalidad)
            ->where('a.nombre', $accion)
            ->pluck('p.efecto');

        if ($effects->contains(fn (string $effect): bool => strcasecmp($effect, 'Deny') === 0)) {
            return false;
        }

        return $effects->contains(fn (string $effect): bool => strcasecmp($effect, 'Allow') === 0);
    }
}
