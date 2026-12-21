<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RequisitosConvocatoriaCu2Test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->crearEsquema();
    }

    protected function tearDown(): void
    {
        foreach ([
            'Rol_Privilegio', 'Privilegio', 'Accion', 'Funcionalidad',
            'Convocatoria_Requisito', 'Requisito', 'Convocatoria', 'Usuario', 'Rol', 'Persona',
        ] as $tabla) {
            Schema::dropIfExists($tabla);
        }

        parent::tearDown();
    }

    public function test_aplica_los_tres_tipos_y_a_isla_los_requisitos_por_convocatoria(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Listar', 'Consultar', 'Registrar']);
        $primera = $this->crearConvocatoria();
        $segunda = $this->crearConvocatoria(2);

        $general = $this->registrar($usuario, $primera, [
            'nombre' => 'Documento común',
            'tipo_aplicacion' => 'General',
        ])->assertCreated()->json('data');
        $catedra = $this->registrar($usuario, $segunda, [
            'nombre' => 'Documento para cátedra',
            'tipo_aplicacion' => 'Cátedra',
        ])->assertCreated()->json('data');
        $sala = $this->registrar($usuario, $segunda, [
            'nombre' => 'Documento para sala',
            'tipo_aplicacion' => 'Sala de Cómputo',
        ])->assertCreated()->json('data');

        $this->actingAs($usuario, 'web')->getJson("/api/convocatorias/{$primera}/requisitos")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_convocatoria', $primera)
            ->assertJsonPath('data.0.tipo_aplicacion', 'General');
        $this->getJson("/api/convocatorias/{$segunda}/requisitos")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.tipo_aplicacion', 'Cátedra')
            ->assertJsonPath('data.1.tipo_aplicacion', 'Sala de Cómputo');

        $this->getJson("/api/convocatorias/{$segunda}/requisitos/{$general['id_convocatoria_requisito']}")
            ->assertNotFound();
        $this->assertDatabaseHas('Convocatoria_Requisito', [
            'id_convocatoria_requisito' => $catedra['id_convocatoria_requisito'],
            'id_convocatoria' => $segunda,
            'id_requisito' => $catedra['id_requisito'],
        ]);
        $this->assertDatabaseHas('Convocatoria_Requisito', [
            'id_convocatoria_requisito' => $sala['id_convocatoria_requisito'],
            'id_convocatoria' => $segunda,
        ]);
    }

    public function test_el_catalogo_de_requisitos_solo_acepta_tipos_de_aplicacion_definidos(): void
    {
        $usuario = $this->crearUsuarioConPermisos([]);
        $this->otorgar($usuario, 'Registrar', 'Allow', 'Requisitos');

        $this->actingAs($usuario, 'web')->postJson('/api/catalogos/requisitos', [
            'nombre' => 'Requisito general',
            'tipo_aplicacion' => 'General',
            'tipo_acreditacion' => 'Documental',
        ])->assertCreated()
            ->assertJsonPath('data.tipo_aplicacion', 'General')
            ->assertJsonPath('data.tipo_acreditacion', 'Documental');

        $this->postJson('/api/catalogos/requisitos', [
            'nombre' => 'Requisito con tipo inválido',
            'tipo_aplicacion' => 'Obligatorio',
        ])->assertUnprocessable()->assertJsonValidationErrors('tipo_aplicacion');

        $this->postJson('/api/catalogos/requisitos', [
            'nombre' => 'Requisito con acreditación inválida',
            'tipo_acreditacion' => 'Certificado',
        ])->assertUnprocessable()->assertJsonValidationErrors('tipo_acreditacion');
    }

    public function test_reutiliza_definiciones_iguales_y_evita_asignarlas_dos_veces_a_una_convocatoria(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Registrar']);
        $primera = $this->crearConvocatoria();
        $segunda = $this->crearConvocatoria(2);
        $datos = [
            'nombre' => 'Certificado de estudios',
            'descripcion' => 'Documento académico.',
            'tipo_aplicacion' => 'General',
            'tipo_acreditacion' => 'Documento',
        ];

        $idDefinicion = $this->registrar($usuario, $primera, $datos)
            ->assertCreated()->json('data.id_requisito');
        $this->registrar($usuario, $segunda, $datos)
            ->assertCreated()->assertJsonPath('data.id_requisito', $idDefinicion);
        $this->registrar($usuario, $primera, $datos)
            ->assertUnprocessable()->assertJsonValidationErrors('nombre');

        $this->assertDatabaseCount('Requisito', 1);
        $this->assertDatabaseCount('Convocatoria_Requisito', 2);
    }

    public function test_lista_y_asocia_un_requisito_existente_del_catalogo(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Listar', 'Registrar']);
        $convocatoria = $this->crearConvocatoria();
        $idRequisito = DB::table('Requisito')->insertGetId([
            'nombre' => 'Certificado de notas',
            'descripcion' => 'Emitido por la universidad.',
            'tipo_aplicacion' => 'General',
            'tipo_acreditacion' => 'Documental',
        ], 'id_requisito');
        $url = "/api/convocatorias/{$convocatoria}/requisitos";

        $this->actingAs($usuario, 'web')
            ->getJson("{$url}/opciones")
            ->assertOk()
            ->assertJsonPath('data.0.id_requisito', $idRequisito)
            ->assertJsonPath('data.0.nombre', 'Certificado de notas');

        $this->postJson($url, [
            'id_requisito' => $idRequisito,
            'nombre' => 'Certificado de notas',
            'descripcion' => 'Emitido por la universidad.',
            'tipo_aplicacion' => 'General',
            'tipo_acreditacion' => 'Documental',
        ])->assertCreated()->assertJsonPath('data.id_requisito', $idRequisito);

        $this->assertDatabaseCount('Requisito', 1);
        $this->assertDatabaseHas('Convocatoria_Requisito', [
            'id_convocatoria' => $convocatoria,
            'id_requisito' => $idRequisito,
        ]);
    }

    public function test_valida_tipo_aplicacion_y_longitudes_del_modelo(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Registrar']);
        $convocatoria = $this->crearConvocatoria();

        $this->registrar($usuario, $convocatoria, [
            'nombre' => str_repeat('n', 161),
            'tipo_aplicacion' => 'Oferta',
            'tipo_acreditacion' => str_repeat('a', 41),
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'nombre', 'tipo_aplicacion', 'tipo_acreditacion',
        ]);

        $this->assertDatabaseCount('Requisito', 0);
        $this->assertDatabaseCount('Convocatoria_Requisito', 0);
    }

    public function test_lista_y_registra_con_allow_explicito_y_deny_prevalece(): void
    {
        $usuario = $this->crearUsuarioConPermisos([]);
        $convocatoria = $this->crearConvocatoria();
        $url = "/api/convocatorias/{$convocatoria}/requisitos";
        $datos = ['nombre' => 'General', 'tipo_aplicacion' => 'General'];

        $this->actingAs($usuario, 'web')->getJson($url)->assertForbidden();
        $this->postJson($url, $datos)->assertForbidden();

        $this->otorgar($usuario, 'Listar', 'Allow');
        $this->otorgar($usuario, 'Registrar', 'Allow');
        $this->getJson($url)->assertOk();
        $this->postJson($url, $datos)->assertCreated();

        $this->otorgar($usuario, 'Listar', 'Deny');
        $this->otorgar($usuario, 'Registrar', 'Deny');
        $this->getJson($url)->assertForbidden();
        $this->postJson($url, $datos)->assertForbidden();
        $this->assertDatabaseCount('Convocatoria_Requisito', 1);
    }

    public function test_edita_copia_de_convocatoria_y_bloquea_cambios_tras_publicacion(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Listar', 'Consultar', 'Registrar', 'Editar']);
        $convocatoria = $this->crearConvocatoria();
        $url = "/api/convocatorias/{$convocatoria}/requisitos";
        $creado = $this->actingAs($usuario, 'web')->postJson($url, [
            'nombre' => 'Documento',
            'tipo_aplicacion' => 'General',
        ])->assertCreated()->json('data');

        $this->putJson("{$url}/{$creado['id_convocatoria_requisito']}", [
            'nombre' => 'Documento actualizado',
            'tipo_aplicacion' => 'Cátedra',
        ])->assertOk()->assertJsonPath('data.tipo_aplicacion', 'Cátedra');
        $this->assertDatabaseHas('Requisito', [
            'id_requisito' => $creado['id_requisito'],
            'tipo_aplicacion' => 'General',
        ]);
        $this->assertDatabaseHas('Convocatoria_Requisito', [
            'id_convocatoria_requisito' => $creado['id_convocatoria_requisito'],
            'tipo_aplicacion' => 'Cátedra',
        ]);

        DB::table('Convocatoria')->where('id_convocatoria', $convocatoria)->update(['estado' => 'Publicada']);
        $this->getJson("/api/convocatorias/{$convocatoria}/requisitos/permisos")
            ->assertOk()
            ->assertJsonPath('data.registrar', false)
            ->assertJsonPath('data.editar', false)
            ->assertJsonPath('data.configurable', false);
        $this->postJson($url, ['tipo_aplicacion' => 'General'])->assertStatus(409);
        $this->putJson("{$url}/{$creado['id_convocatoria_requisito']}", [
            'nombre' => 'Cambio rechazado',
            'tipo_aplicacion' => 'General',
        ])->assertStatus(409);

        $this->assertDatabaseHas('Convocatoria_Requisito', [
            'id_convocatoria_requisito' => $creado['id_convocatoria_requisito'],
            'nombre' => 'Documento actualizado',
            'tipo_aplicacion' => 'Cátedra',
        ]);

        DB::table('Convocatoria')->where('id_convocatoria', $convocatoria)->update(['estado' => 'En evaluación']);
        $this->getJson("/api/convocatorias/{$convocatoria}/requisitos/permisos")
            ->assertOk()
            ->assertJsonPath('data.registrar', false)
            ->assertJsonPath('data.editar', false)
            ->assertJsonPath('data.configurable', false);
        $this->postJson($url, ['tipo_aplicacion' => 'General'])->assertStatus(409);
    }

    public function test_detalle_requiere_convocatoria_y_privilegio_de_consulta(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Registrar']);
        $convocatoria = $this->crearConvocatoria();
        $otro = $this->crearConvocatoria(2);
        $url = "/api/convocatorias/{$convocatoria}/requisitos";
        $idRequisito = $this->actingAs($usuario, 'web')->postJson($url, [
            'tipo_aplicacion' => 'Sala de Cómputo',
        ])->assertCreated()->json('data.id_convocatoria_requisito');

        $this->getJson("{$url}/{$idRequisito}")->assertForbidden();
        $this->otorgar($usuario, 'Consultar', 'Allow');
        $this->getJson("{$url}/{$idRequisito}")
            ->assertOk()->assertJsonPath('data.tipo_aplicacion', 'Sala de Cómputo');
        $this->getJson("/api/convocatorias/{$otro}/requisitos/{$idRequisito}")->assertNotFound();
    }

    private function registrar(User $usuario, int $convocatoria, array $datos)
    {
        return $this->actingAs($usuario, 'web')
            ->postJson("/api/convocatorias/{$convocatoria}/requisitos", $datos);
    }

    private function crearUsuarioConPermisos(array $acciones): User
    {
        $persona = DB::table('Persona')->insertGetId(['nombres' => 'Configurador'], 'id_persona');
        $rol = DB::table('Rol')->insertGetId(['nombre' => 'Configurador'], 'id_rol');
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

    private function otorgar(
        User $usuario,
        string $accion,
        string $efecto,
        string $funcionalidadNombre = 'Convocatorias',
    ): void {
        $funcionalidad = DB::table('Funcionalidad')->where('nombre', $funcionalidadNombre)->value('id_funcionalidad');
        $funcionalidad ??= DB::table('Funcionalidad')->insertGetId([
            'nombre' => $funcionalidadNombre,
            'descripcion' => 'Gestión de convocatorias',
        ], 'id_funcionalidad');
        $idAccion = DB::table('Accion')->where('nombre', $accion)->value('id_accion');
        $idAccion ??= DB::table('Accion')->insertGetId([
            'nombre' => $accion,
            'descripcion' => $accion,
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
        });
        Schema::create('Rol', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_rol');
            $tabla->string('nombre', 80)->nullable()->unique();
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
        Schema::create('Requisito', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_requisito');
            $tabla->string('nombre', 160)->nullable();
            $tabla->text('descripcion')->nullable();
            $tabla->string('tipo_aplicacion', 30)->nullable();
            $tabla->string('tipo_acreditacion', 40)->nullable();
        });
        Schema::create('Convocatoria_Requisito', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_convocatoria_requisito');
            $tabla->unsignedBigInteger('id_convocatoria')->nullable();
            $tabla->unsignedBigInteger('id_requisito')->nullable();
            $tabla->string('nombre', 160)->nullable();
            $tabla->text('descripcion')->nullable();
            $tabla->string('tipo_aplicacion', 30)->nullable();
            $tabla->string('tipo_acreditacion', 40)->nullable();
            $tabla->unique(['id_convocatoria', 'id_requisito']);
            $tabla->foreign('id_convocatoria')->references('id_convocatoria')->on('Convocatoria');
            $tabla->foreign('id_requisito')->references('id_requisito')->on('Requisito');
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
