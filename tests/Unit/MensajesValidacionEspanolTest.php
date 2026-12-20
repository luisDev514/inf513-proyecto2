<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class MensajesValidacionEspanolTest extends TestCase
{
    public function test_las_validaciones_genericas_se_muestran_en_espanol(): void
    {
        config(['app.locale' => 'es']);

        $validator = Validator::make(
            ['correo_acceso' => ''],
            ['correo_acceso' => ['required', 'email']],
        );

        $this->assertSame(
            'El campo correo de acceso es obligatorio.',
            $validator->errors()->first('correo_acceso'),
        );
    }
}
