<?php

namespace Database\Seeders;

use App\Models\Rol;
use Illuminate\Database\Seeder;

class PostulanteRoleSeeder extends Seeder
{
    public function run(): void
    {
        Rol::query()->firstOrCreate(
            ['nombre' => 'Postulante'],
            ['descripcion' => 'Rol de postulante.'],
        );
    }
}
