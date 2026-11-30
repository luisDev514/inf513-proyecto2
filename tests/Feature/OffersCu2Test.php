<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OffersCu2Test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->crearEsquema();
    }

    protected function tearDown(): void
    {
        foreach ([
            'Rol_Privilegio', 'Privilegio', 'Accion', 'Funcionalidad', 'Asignacion_Evaluador',
            'Area_Oferta', 'Oferta_Sala_Computo', 'Oferta_Catedra', 'Oferta_auxiliatura',
            'Area_conocimiento', 'Tipo_Laboratorio', 'Materia', 'Convocatoria', 'Usuario', 'Rol', 'Persona',
        ] as $tabla) {
            Schema::dropIfExists($tabla);
        }

        parent::tearDown();
    }

    public function test_registra_lista_y_consulta_oferta_de_catedra(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Listar', 'Consultar', 'Registrar']);
        $convocatoria = $this->crearConvocatoria();
        $materia = DB::table('Materia')->insertGetId([
            'codigo' => 'INF-101',
            'nombre' => 'Fundamentos de programación',
        ], 'id_materia');

        $respuesta = $this->actingAs($usuario, 'web')->postJson("/api/convocatorias/{$convocatoria}/ofertas", [
            'tipo' => 'Catedra',
            'cantidad_plazas' => 2,
            'id_materia' => $materia,
        ])->assertCreated()
            ->assertJsonPath('data.tipo', 'Catedra')
            ->assertJsonPath('data.cantidad_plazas', 2)
            ->assertJsonPath('data.materia.codigo', 'INF-101');

        $idOferta = $respuesta->json('data.id_oferta');
        $this->assertDatabaseHas('Oferta_auxiliatura', [
            'id_oferta' => $idOferta,
            'id_convocatoria' => $convocatoria,
            'cantidad_plazas' => 2,
        ]);
        $this->assertDatabaseHas('Oferta_Catedra', [
            'id_oferta' => $idOferta,
            'id_materia' => $materia,
        ]);
        $this->assertDatabaseCount('Oferta_Sala_Computo', 0);

        $this->getJson("/api/convocatorias/{$convocatoria}/ofertas")
            ->assertOk()->assertJsonPath('data.0.id_oferta', $idOferta);
        $this->getJson("/api/convocatorias/{$convocatoria}/ofertas/{$idOferta}")
            ->assertOk()->assertJsonPath('data.materia.nombre', 'Fundamentos de programación');
    }

    public function test_registra_oferta_de_sala_con_areas_que_suman_cien(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Listar', 'Consultar', 'Registrar']);
        $convocatoria = $this->crearConvocatoria();
        $tipo = DB::table('Tipo_Laboratorio')->insertGetId(['nombre' => 'Laboratorio de redes'], 'id_tipo_laboratorio');
        $areaUno = DB::table('Area_conocimiento')->insertGetId(['nombre' => 'Redes'], 'id_area_conocimiento');
        $areaDos = DB::table('Area_conocimiento')->insertGetId(['nombre' => 'Sistemas'], 'id_area_conocimiento');

        $respuesta = $this->actingAs($usuario, 'web')->postJson("/api/convocatorias/{$convocatoria}/ofertas", [
            'tipo' => 'SalaComputo',
            'cantidad_plazas' => 3,
            'id_tipo_laboratorio' => $tipo,
            'areas' => [
                ['id_area_conocimiento' => $areaUno, 'ponderacion' => 37.5],
                ['id_area_conocimiento' => $areaDos, 'ponderacion' => 62.5],
            ],
        ])->assertCreated()->assertJsonPath('data.tipo', 'SalaComputo');

        $idOferta = $respuesta->json('data.id_oferta');
        $this->assertDatabaseHas('Oferta_Sala_Computo', [
            'id_oferta' => $idOferta,
            'id_tipo_laboratorio' => $tipo,
        ]);
        $this->assertDatabaseCount('Area_Oferta', 2);
        $this->getJson("/api/convocatorias/{$convocatoria}/ofertas/{$idOferta}")
            ->assertOk()
            ->assertJsonPath('data.areas.0.ponderacion', 37.5)
            ->assertJsonPath('data.areas.1.ponderacion', 62.5);
    }

    public function test_rechaza_sala_sin_areas_o_ponderaciones_que_no_suman_cien(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Registrar']);
        $convocatoria = $this->crearConvocatoria();
        $tipo = DB::table('Tipo_Laboratorio')->insertGetId(['nombre' => 'Laboratorio'], 'id_tipo_laboratorio');
        $area = DB::table('Area_conocimiento')->insertGetId(['nombre' => 'Programación'], 'id_area_conocimiento');

        $datos = [
            'tipo' => 'SalaComputo',
            'cantidad_plazas' => 1,
            'id_tipo_laboratorio' => $tipo,
            'areas' => [['id_area_conocimiento' => $area, 'ponderacion' => 90]],
        ];
        $this->actingAs($usuario, 'web')->postJson("/api/convocatorias/{$convocatoria}/ofertas", $datos)
            ->assertUnprocessable()->assertJsonValidationErrors('areas');

        $datos['areas'] = [];
        $this->postJson("/api/convocatorias/{$convocatoria}/ofertas", $datos)
            ->assertUnprocessable()->assertJsonValidationErrors('areas');
        $this->assertDatabaseCount('Oferta_auxiliatura', 0);
        $this->assertDatabaseCount('Area_Oferta', 0);
    }

    public function test_catedra_rechaza_areas_y_vacantes_fuera_de_rango(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Registrar']);
        $convocatoria = $this->crearConvocatoria();
        $materia = DB::table('Materia')->insertGetId(['nombre' => 'Materia'], 'id_materia');
        $area = DB::table('Area_conocimiento')->insertGetId(['nombre' => 'Área'], 'id_area_conocimiento');
        $url = "/api/convocatorias/{$convocatoria}/ofertas";

        $this->actingAs($usuario, 'web')->postJson($url, [
            'tipo' => 'Catedra',
            'cantidad_plazas' => 1,
            'id_materia' => $materia,
            'areas' => [['id_area_conocimiento' => $area, 'ponderacion' => 100]],
        ])->assertUnprocessable()->assertJsonValidationErrors('areas');

        foreach ([0, 32768] as $plazas) {
            $this->postJson($url, [
                'tipo' => 'Catedra',
                'cantidad_plazas' => $plazas,
                'id_materia' => $materia,
            ])->assertUnprocessable()->assertJsonValidationErrors('cantidad_plazas');
        }

        $this->assertDatabaseCount('Oferta_auxiliatura', 0);
    }

    public function test_rechaza_catalogos_inexistentes_y_areas_repetidas(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Registrar']);
        $convocatoria = $this->crearConvocatoria();
        $url = "/api/convocatorias/{$convocatoria}/ofertas";
        $this->actingAs($usuario, 'web')->postJson($url, [
            'tipo' => 'Catedra',
            'cantidad_plazas' => 1,
            'id_materia' => 999,
        ])->assertUnprocessable()->assertJsonValidationErrors('id_materia');

        $tipo = DB::table('Tipo_Laboratorio')->insertGetId(['nombre' => 'Laboratorio'], 'id_tipo_laboratorio');
        $area = DB::table('Area_conocimiento')->insertGetId(['nombre' => 'Área'], 'id_area_conocimiento');
        $this->postJson($url, [
            'tipo' => 'SalaComputo',
            'cantidad_plazas' => 1,
            'id_tipo_laboratorio' => $tipo,
            'areas' => [
                ['id_area_conocimiento' => $area, 'ponderacion' => 50],
                ['id_area_conocimiento' => $area, 'ponderacion' => 50],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('areas.1.id_area_conocimiento');

        $this->postJson($url, [
            'tipo' => 'SalaComputo',
            'cantidad_plazas' => 1,
            'id_tipo_laboratorio' => 999,
            'areas' => [['id_area_conocimiento' => 999, 'ponderacion' => 100]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['id_tipo_laboratorio', 'areas.0.id_area_conocimiento']);
        $this->assertDatabaseCount('Oferta_auxiliatura', 0);
    }

    public function test_oferta_y_detalle_siempre_pertenecen_a_la_convocatoria_de_la_ruta(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Listar', 'Consultar', 'Registrar']);
        $primera = $this->crearConvocatoria();
        $segunda = $this->crearConvocatoria(2);
        $materia = DB::table('Materia')->insertGetId(['nombre' => 'Materia'], 'id_materia');
        $url = "/api/convocatorias/{$primera}/ofertas";
        $idOferta = $this->actingAs($usuario, 'web')->postJson($url, [
            'tipo' => 'Catedra', 'cantidad_plazas' => 1, 'id_materia' => $materia,
        ])->assertCreated()->json('data.id_oferta');

        $this->getJson("/api/convocatorias/{$segunda}/ofertas/{$idOferta}")->assertNotFound();
        $this->getJson('/api/convocatorias/9999/ofertas')->assertNotFound();
    }

    public function test_privilegios_allow_y_deny_se_aplican_en_endpoints_de_ofertas(): void
    {
        $usuario = $this->crearUsuarioConPermisos([]);
        $convocatoria = $this->crearConvocatoria();
        $url = "/api/convocatorias/{$convocatoria}/ofertas";
        $this->actingAs($usuario, 'web')->getJson($url)->assertForbidden();

        $materia = DB::table('Materia')->insertGetId(['nombre' => 'Materia'], 'id_materia');
        $this->otorgar($usuario, 'Registrar', 'Allow');
        $this->postJson($url, [
            'tipo' => 'Catedra', 'cantidad_plazas' => 1, 'id_materia' => $materia,
        ])->assertCreated();

        $this->otorgar($usuario, 'Listar', 'Allow');
        $this->otorgar($usuario, 'Listar', 'Deny');
        $this->getJson($url)->assertForbidden();
    }

    public function test_convocatoria_publicada_impide_crear_o_editar_ofertas(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Registrar', 'Editar', 'Consultar']);
        $convocatoria = $this->crearConvocatoria();
        $materia = DB::table('Materia')->insertGetId(['nombre' => 'Materia'], 'id_materia');
        $url = "/api/convocatorias/{$convocatoria}/ofertas";
        $idOferta = $this->actingAs($usuario, 'web')->postJson($url, [
            'tipo' => 'Catedra', 'cantidad_plazas' => 1, 'id_materia' => $materia,
        ])->assertCreated()->json('data.id_oferta');

        DB::table('Convocatoria')->where('id_convocatoria', $convocatoria)->update(['estado' => 'Publicada']);
        $this->postJson($url, [
            'tipo' => 'Catedra', 'cantidad_plazas' => 1, 'id_materia' => $materia,
        ])->assertStatus(409);
        $this->putJson("{$url}/{$idOferta}", [
            'tipo' => 'Catedra', 'cantidad_plazas' => 4, 'id_materia' => $materia,
        ])->assertStatus(409);
        $this->assertDatabaseHas('Oferta_auxiliatura', ['id_oferta' => $idOferta, 'cantidad_plazas' => 1]);
    }

    public function test_publica_convocatoria_con_ofertas_validas_y_rechaza_republicacion(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Registrar', 'Editar', 'Publicar']);
        $convocatoria = $this->crearConvocatoria();
        $materia = DB::table('Materia')->insertGetId(['nombre' => 'Materia válida'], 'id_materia');
        $this->actingAs($usuario, 'web')->postJson("/api/convocatorias/{$convocatoria}/ofertas", [
            'tipo' => 'Catedra',
            'cantidad_plazas' => 2,
            'id_materia' => $materia,
        ])->assertCreated();

        $url = "/api/convocatorias/{$convocatoria}/publicar";
        $this->postJson($url)->assertOk()->assertJsonPath('data.estado', 'Publicada');
        $this->postJson($url)->assertStatus(409);
        $this->assertDatabaseHas('Convocatoria', [
            'id_convocatoria' => $convocatoria,
            'estado' => 'Publicada',
        ]);
        $this->putJson("/api/convocatorias/{$convocatoria}/ofertas/1", [
            'tipo' => 'Catedra',
            'cantidad_plazas' => 3,
            'id_materia' => $materia,
        ])->assertStatus(409);
    }

    public function test_publicacion_requiere_oferta_y_privilegio_publicar_sin_deny(): void
    {
        $usuario = $this->crearUsuarioConPermisos([]);
        $convocatoria = $this->crearConvocatoria();
        $url = "/api/convocatorias/{$convocatoria}/publicar";
        $this->actingAs($usuario, 'web')->postJson($url)->assertForbidden();

        $this->otorgar($usuario, 'Publicar', 'Allow');
        $this->postJson($url)->assertUnprocessable()->assertJsonValidationErrors('ofertas');
        $this->otorgar($usuario, 'Publicar', 'Deny');
        $this->postJson($url)->assertForbidden();
        $this->assertDatabaseHas('Convocatoria', [
            'id_convocatoria' => $convocatoria,
            'estado' => null,
        ]);
    }

    public function test_edita_sala_sin_recrear_areas_que_siguen_asociadas(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Registrar', 'Editar']);
        $convocatoria = $this->crearConvocatoria();
        $tipo = DB::table('Tipo_Laboratorio')->insertGetId(['nombre' => 'Laboratorio'], 'id_tipo_laboratorio');
        $areaUno = DB::table('Area_conocimiento')->insertGetId(['nombre' => 'Redes'], 'id_area_conocimiento');
        $areaDos = DB::table('Area_conocimiento')->insertGetId(['nombre' => 'Sistemas'], 'id_area_conocimiento');
        $url = "/api/convocatorias/{$convocatoria}/ofertas";
        $creada = $this->actingAs($usuario, 'web')->postJson($url, [
            'tipo' => 'SalaComputo',
            'cantidad_plazas' => 2,
            'id_tipo_laboratorio' => $tipo,
            'areas' => [
                ['id_area_conocimiento' => $areaUno, 'ponderacion' => 50],
                ['id_area_conocimiento' => $areaDos, 'ponderacion' => 50],
            ],
        ])->assertCreated();
        $idOferta = $creada->json('data.id_oferta');
        $idAreaUno = DB::table('Area_Oferta')->where('id_oferta', $idOferta)
            ->where('id_area_conocimiento', $areaUno)->value('id_area_oferta');

        $this->putJson("{$url}/{$idOferta}", [
            'tipo' => 'SalaComputo',
            'cantidad_plazas' => 4,
            'id_tipo_laboratorio' => $tipo,
            'areas' => [
                ['id_area_conocimiento' => $areaUno, 'ponderacion' => 60],
                ['id_area_conocimiento' => $areaDos, 'ponderacion' => 40],
            ],
        ])->assertOk()->assertJsonPath('data.cantidad_plazas', 4);

        $this->assertDatabaseCount('Area_Oferta', 2);
        $this->assertDatabaseHas('Area_Oferta', [
            'id_area_oferta' => $idAreaUno,
            'ponderacion' => '60.00',
        ]);
    }

    public function test_no_quita_area_ya_referenciada_por_asignacion_de_evaluador(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Registrar', 'Editar']);
        $convocatoria = $this->crearConvocatoria();
        $tipo = DB::table('Tipo_Laboratorio')->insertGetId(['nombre' => 'Laboratorio'], 'id_tipo_laboratorio');
        $areaUno = DB::table('Area_conocimiento')->insertGetId(['nombre' => 'Redes'], 'id_area_conocimiento');
        $areaDos = DB::table('Area_conocimiento')->insertGetId(['nombre' => 'Sistemas'], 'id_area_conocimiento');
        $url = "/api/convocatorias/{$convocatoria}/ofertas";
        $idOferta = $this->actingAs($usuario, 'web')->postJson($url, [
            'tipo' => 'SalaComputo',
            'cantidad_plazas' => 2,
            'id_tipo_laboratorio' => $tipo,
            'areas' => [
                ['id_area_conocimiento' => $areaUno, 'ponderacion' => 50],
                ['id_area_conocimiento' => $areaDos, 'ponderacion' => 50],
            ],
        ])->assertCreated()->json('data.id_oferta');
        $idAreaOferta = DB::table('Area_Oferta')->where('id_oferta', $idOferta)
            ->where('id_area_conocimiento', $areaUno)->value('id_area_oferta');
        DB::table('Asignacion_Evaluador')->insert(['id_area_oferta' => $idAreaOferta]);

        $this->putJson("{$url}/{$idOferta}", [
            'tipo' => 'SalaComputo',
            'cantidad_plazas' => 5,
            'id_tipo_laboratorio' => $tipo,
            'areas' => [['id_area_conocimiento' => $areaDos, 'ponderacion' => 100]],
        ])->assertStatus(409);

        $this->assertDatabaseHas('Oferta_auxiliatura', ['id_oferta' => $idOferta, 'cantidad_plazas' => 2]);
        $this->assertDatabaseHas('Area_Oferta', ['id_area_oferta' => $idAreaOferta, 'ponderacion' => '50.00']);
    }

    private function crearUsuarioConPermisos(array $acciones): User
    {
        $persona = DB::table('Persona')->insertGetId(['nombres' => 'Usuario', 'apellidos' => 'Prueba'], 'id_persona');
        $rol = DB::table('Rol')->insertGetId(['nombre' => 'Configurador', 'descripcion' => 'Rol de prueba'], 'id_rol');
        $usuario = User::query()->create([
            'id_persona' => $persona,
            'id_rol' => $rol,
            'nombre_usuario' => 'configurador',
            'correo_acceso' => 'configurador@example.test',
            'password_hash' => Hash::make('ClaveSegura123'),
            'estado' => 'Habilitado',
        ]);

        foreach ($acciones as $accion) {
            $this->otorgar($usuario, $accion, 'Allow');
        }

        return $usuario;
    }

    private function otorgar(User $usuario, string $accion, string $efecto): void
    {
        $funcionalidad = DB::table('Funcionalidad')->where('nombre', 'Convocatorias')->value('id_funcionalidad');
        $funcionalidad ??= DB::table('Funcionalidad')->insertGetId([
            'nombre' => 'Convocatorias', 'descripcion' => 'Gestión de convocatorias',
        ], 'id_funcionalidad');
        $idAccion = DB::table('Accion')->where('nombre', $accion)->value('id_accion');
        $idAccion ??= DB::table('Accion')->insertGetId([
            'nombre' => $accion, 'descripcion' => $accion,
        ], 'id_accion');
        $idPrivilegio = DB::table('Privilegio')->where([
            'id_funcionalidad' => $funcionalidad,
            'id_accion' => $idAccion,
            'efecto' => $efecto,
        ])->value('id_privilegio');
        $idPrivilegio ??= DB::table('Privilegio')->insertGetId([
            'id_funcionalidad' => $funcionalidad,
            'id_accion' => $idAccion,
            'efecto' => $efecto,
        ], 'id_privilegio');
        DB::table('Rol_Privilegio')->insertOrIgnore([
            'id_rol' => $usuario->id_rol,
            'id_privilegio' => $idPrivilegio,
        ]);
    }

    private function crearConvocatoria(int $numero = 1): int
    {
        return (int) DB::table('Convocatoria')->insertGetId([
            'numero' => $numero,
            'gestion' => 2026,
            'estado' => null,
            'max_postulaciones' => 4,
        ], 'id_convocatoria');
    }

    private function crearEsquema(): void
    {
        Schema::create('Persona', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_persona');
            $tabla->string('nombres', 120)->nullable();
            $tabla->string('apellidos', 120)->nullable();
        });
        Schema::create('Rol', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_rol');
            $tabla->string('nombre', 80)->nullable()->unique();
            $tabla->string('descripcion', 255)->nullable();
        });
        Schema::create('Usuario', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_usuario');
            $tabla->unsignedBigInteger('id_persona')->unique();
            $tabla->unsignedBigInteger('id_rol')->nullable();
            $tabla->string('nombre_usuario', 80)->unique();
            $tabla->string('correo_acceso', 180);
            $tabla->string('password_hash', 255);
            $tabla->string('estado', 20)->nullable();
            $tabla->foreign('id_persona')->references('id_persona')->on('Persona');
            $tabla->foreign('id_rol')->references('id_rol')->on('Rol');
        });
        Schema::create('Convocatoria', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_convocatoria');
            $tabla->integer('numero')->nullable();
            $tabla->smallInteger('gestion')->nullable();
            $tabla->string('estado', 30)->nullable();
            $tabla->smallInteger('max_postulaciones')->nullable();
        });
        Schema::create('Materia', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_materia');
            $tabla->string('codigo', 30)->nullable()->unique();
            $tabla->string('nombre', 150)->nullable();
        });
        Schema::create('Tipo_Laboratorio', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_tipo_laboratorio');
            $tabla->string('nombre', 100)->nullable();
        });
        Schema::create('Area_conocimiento', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_area_conocimiento');
            $tabla->string('nombre', 150)->nullable();
        });
        Schema::create('Oferta_auxiliatura', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_oferta');
            $tabla->unsignedBigInteger('id_convocatoria')->nullable();
            $tabla->smallInteger('cantidad_plazas')->nullable();
            $tabla->foreign('id_convocatoria')->references('id_convocatoria')->on('Convocatoria');
        });
        Schema::create('Oferta_Catedra', function (Blueprint $tabla): void {
            $tabla->unsignedBigInteger('id_oferta')->primary();
            $tabla->unsignedBigInteger('id_materia')->nullable();
            $tabla->foreign('id_oferta')->references('id_oferta')->on('Oferta_auxiliatura');
            $tabla->foreign('id_materia')->references('id_materia')->on('Materia');
        });
        Schema::create('Oferta_Sala_Computo', function (Blueprint $tabla): void {
            $tabla->unsignedBigInteger('id_oferta')->primary();
            $tabla->unsignedBigInteger('id_tipo_laboratorio')->nullable();
            $tabla->foreign('id_oferta')->references('id_oferta')->on('Oferta_auxiliatura');
            $tabla->foreign('id_tipo_laboratorio')->references('id_tipo_laboratorio')->on('Tipo_Laboratorio');
        });
        Schema::create('Area_Oferta', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_area_oferta');
            $tabla->unsignedBigInteger('id_oferta')->nullable();
            $tabla->unsignedBigInteger('id_area_conocimiento')->nullable();
            $tabla->decimal('ponderacion', 5, 2)->nullable();
            $tabla->unique(['id_oferta', 'id_area_conocimiento']);
            $tabla->foreign('id_oferta')->references('id_oferta')->on('Oferta_Sala_Computo');
            $tabla->foreign('id_area_conocimiento')->references('id_area_conocimiento')->on('Area_conocimiento');
        });
        Schema::create('Asignacion_Evaluador', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_asignacion_evaluador');
            $tabla->unsignedBigInteger('id_area_oferta')->nullable();
            $tabla->foreign('id_area_oferta')->references('id_area_oferta')->on('Area_Oferta');
        });
        Schema::create('Funcionalidad', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_funcionalidad');
            $tabla->string('nombre', 100)->unique();
            $tabla->string('descripcion', 255)->nullable();
        });
        Schema::create('Accion', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_accion');
            $tabla->string('nombre', 80)->unique();
            $tabla->string('descripcion', 255)->nullable();
        });
        Schema::create('Privilegio', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_privilegio');
            $tabla->unsignedBigInteger('id_funcionalidad');
            $tabla->unsignedBigInteger('id_accion');
            $tabla->string('efecto', 10);
            $tabla->unique(['id_funcionalidad', 'id_accion', 'efecto']);
            $tabla->foreign('id_funcionalidad')->references('id_funcionalidad')->on('Funcionalidad');
            $tabla->foreign('id_accion')->references('id_accion')->on('Accion');
        });
        Schema::create('Rol_Privilegio', function (Blueprint $tabla): void {
            $tabla->unsignedBigInteger('id_rol');
            $tabla->unsignedBigInteger('id_privilegio');
            $tabla->primary(['id_rol', 'id_privilegio']);
            $tabla->foreign('id_rol')->references('id_rol')->on('Rol');
            $tabla->foreign('id_privilegio')->references('id_privilegio')->on('Privilegio');
        });
    }
}
