<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class AutorizacionRolPrivilegio
{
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
