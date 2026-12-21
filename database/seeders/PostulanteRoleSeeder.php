<?php

namespace Database\Seeders;

use App\Models\Rol;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PostulanteRoleSeeder extends Seeder
{
    public function run(): void
    {
        $rol = Rol::query()->firstOrCreate(
            ['nombre' => 'Postulante'],
            ['descripcion' => 'Rol de postulante.'],
        );

        $funcionalidadId = DB::table('Funcionalidad')->where('nombre', 'Postulaciones')->value('id_funcionalidad');
        if (! $funcionalidadId) {
            $funcionalidadId = DB::table('Funcionalidad')->insertGetId([
                'nombre' => 'Postulaciones',
            ], 'id_funcionalidad');
        }

        foreach (['Listar', 'Registrar'] as $nombreAccion) {
            $accionId = DB::table('Accion')->where('nombre', $nombreAccion)->value('id_accion');
            if (! $accionId) {
                $accionId = DB::table('Accion')->insertGetId([
                    'nombre' => $nombreAccion,
                ], 'id_accion');
            }

            $privilegioId = DB::table('Privilegio')
                ->where('id_funcionalidad', $funcionalidadId)
                ->where('id_accion', $accionId)
                ->where('efecto', 'Allow')
                ->value('id_privilegio');

            if (! $privilegioId) {
                $privilegioId = DB::table('Privilegio')->insertGetId([
                    'id_funcionalidad' => $funcionalidadId,
                    'id_accion' => $accionId,
                    'efecto' => 'Allow',
                ], 'id_privilegio');
            }

            DB::table('Rol_Privilegio')->insertOrIgnore([
                'id_rol' => $rol->id_rol,
                'id_privilegio' => $privilegioId,
            ]);
        }
    }
}
