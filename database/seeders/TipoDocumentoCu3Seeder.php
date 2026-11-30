<?php

namespace Database\Seeders;

use App\Models\TipoDocumento;
use Illuminate\Database\Seeder;

class TipoDocumentoCu3Seeder extends Seeder
{
    public function run(): void
    {
        TipoDocumento::query()->firstOrCreate(
            ['nombre' => 'Formulario oficial de méritos'],
            ['descripcion' => 'Formulario oficial emitido por la universidad; obligatorio para postular.'],
        );
    }
}
