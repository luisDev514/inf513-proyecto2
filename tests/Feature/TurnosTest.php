<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TurnosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->crearEsquema();
    }

    protected function tearDown(): void
    {
        foreach ([
            'Rol_Privilegio', 'Privilegio', 'Accion', 'Funcionalidad', 'Designacion', 'Oferta_Turno',
            'Turno', 'Horario', 'Aula', 'Usuario', 'Rol', 'Persona',
        ] as $tabla) {
            Schema::dropIfExists($tabla);
        }

        parent::tearDown();
    }

    public function test_registra_lista_y_consulta_un_turno_con_sus_relaciones(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Listar', 'Consultar', 'Registrar']);
        $url = '/api/turnos';
        $idAula = $this->crearAula('Laboratorio 1');

        $this->actingAs($usuario, 'web')->getJson("{$url}/aulas")
            ->assertOk()->assertJsonPath('data.0.id_aula', $idAula)
            ->assertJsonPath('data.0.nombre', 'Laboratorio 1');

        $id = $this->registrar($usuario, $url, [
            'hora_inicio' => '07:00',
            'hora_fin' => '11:00',
            'id_aula' => $idAula,
        ])->assertCreated()
            ->assertJsonPath('data.hora_inicio', '07:00')
            ->assertJsonPath('data.hora_fin', '11:00')
            ->assertJsonPath('data.aula', 'Laboratorio 1')
            ->assertJsonPath('data.editable', true)
            ->json('data.id_turno');

        $this->assertDatabaseCount('Horario', 1);
        $this->assertDatabaseCount('Aula', 1);
        $idHorario = DB::table('Horario')->value('id_horario');
        $idAula = DB::table('Aula')->value('id_aula');
        $this->assertDatabaseHas('Turno', [
            'id_turno' => $id,
            'id_horario' => $idHorario,
            'id_aula' => $idAula,
        ]);

        $this->actingAs($usuario, 'web')->getJson($url)
            ->assertOk()
            ->assertJsonPath('data.0.id_turno', $id)
            ->assertJsonPath('data.0.cantidad_ofertas', 0)
            ->assertJsonPath('data.0.cantidad_designaciones', 0);
        $this->getJson("{$url}/{$id}")
            ->assertOk()
            ->assertJsonPath('data.aula', 'Laboratorio 1');
    }

    public function test_usa_aulas_existentes_y_evita_combinaciones_duplicadas(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Registrar']);
        $url = '/api/turnos';
        $idAula = $this->crearAula('Lab 2');
        $datos = ['hora_inicio' => '07:00', 'hora_fin' => '11:00', 'id_aula' => $idAula];

        $this->registrar($usuario, $url, $datos)->assertCreated();
        $this->registrar($usuario, $url, $datos)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('id_aula');

        $this->assertDatabaseCount('Turno', 1);
        $this->assertDatabaseCount('Horario', 1);
        $this->assertDatabaseCount('Aula', 1);
    }

    public function test_valida_duracion_disponibilidad_y_longitud_del_aula(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Registrar']);
        $url = '/api/turnos';
        $idAula = $this->crearAula('Laboratorio');

        $this->registrar($usuario, $url, [
            'hora_inicio' => '07:00', 'hora_fin' => '10:00', 'id_aula' => $idAula,
        ])->assertUnprocessable()->assertJsonValidationErrors('hora_fin');
        $this->registrar($usuario, $url, [
            'hora_inicio' => '06:00', 'hora_fin' => '10:00', 'id_aula' => $idAula,
        ])->assertUnprocessable()->assertJsonValidationErrors('hora_inicio');
        $this->registrar($usuario, $url, [
            'hora_inicio' => '20:00', 'hora_fin' => '24:00', 'id_aula' => $idAula,
        ])->assertUnprocessable()->assertJsonValidationErrors('hora_fin');
        $this->registrar($usuario, $url, [
            'hora_inicio' => '07:00', 'hora_fin' => '11:00', 'id_aula' => 999,
        ])->assertUnprocessable()->assertJsonValidationErrors('id_aula');

        $this->assertDatabaseCount('Turno', 0);
        $this->assertDatabaseCount('Horario', 0);
        $this->assertDatabaseCount('Aula', 1);
    }

    public function test_edita_turno_no_asignado_sin_mutar_las_referencias_compartidas(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Registrar', 'Editar', 'Consultar']);
        $url = '/api/turnos';
        $idAula1 = $this->crearAula('Lab 3');
        $idAula2 = $this->crearAula('Lab 4');
        $id = $this->registrar($usuario, $url, [
            'hora_inicio' => '07:00', 'hora_fin' => '11:00', 'id_aula' => $idAula1,
        ])->assertCreated()->json('data.id_turno');

        $this->putJson("{$url}/{$id}", [
            'hora_inicio' => '08:00', 'hora_fin' => '12:00', 'id_aula' => $idAula2,
        ])->assertOk()
            ->assertJsonPath('data.hora_inicio', '08:00')
            ->assertJsonPath('data.aula', 'Lab 4');

        $this->getJson("{$url}/{$id}")->assertOk()->assertJsonPath('data.hora_fin', '12:00');
        $this->assertDatabaseCount('Horario', 2);
        $this->assertDatabaseCount('Aula', 2);
    }

    public function test_no_edita_turnos_asociados_a_oferta_o_designacion(): void
    {
        $usuario = $this->crearUsuarioConPermisos(['Registrar', 'Editar']);
        $url = '/api/turnos';
        $idAula5 = $this->crearAula('Lab 5');
        $idAula6 = $this->crearAula('Lab 6');
        $idOferta = $this->registrar($usuario, $url, [
            'hora_inicio' => '07:00', 'hora_fin' => '11:00', 'id_aula' => $idAula5,
        ])->assertCreated()->json('data.id_turno');
        $idDesignado = $this->registrar($usuario, $url, [
            'hora_inicio' => '08:00', 'hora_fin' => '12:00', 'id_aula' => $idAula5,
        ])->assertCreated()->json('data.id_turno');
        $vinculoOferta = DB::table('Oferta_Turno')->insertGetId([
            'id_oferta' => 10,
            'id_turno' => $idOferta,
        ], 'id_oferta_turno');
        $vinculoDesignacion = DB::table('Oferta_Turno')->insertGetId([
            'id_oferta' => 11,
            'id_turno' => $idDesignado,
        ], 'id_oferta_turno');
        DB::table('Designacion')->insert([
            'id_oferta_turno' => $vinculoDesignacion,
        ]);

        foreach ([$idOferta, $idDesignado] as $id) {
            $this->putJson("{$url}/{$id}", [
                'hora_inicio' => '09:00', 'hora_fin' => '13:00', 'id_aula' => $idAula6,
            ])->assertStatus(409);
        }
        $this->assertDatabaseHas('Turno', ['id_turno' => $idOferta, 'id_aula' => DB::table('Turno')->where('id_turno', $idOferta)->value('id_aula')]);
        $this->assertDatabaseHas('Designacion', ['id_oferta_turno' => $vinculoDesignacion]);
    }

    public function test_aplica_privilegios_allow_deny_y_rechaza_sin_privilegio(): void
    {
        $usuario = $this->crearUsuarioConPermisos([]);
        $url = '/api/turnos';
        $idAula = $this->crearAula('Lab 7');

        $this->actingAs($usuario, 'web')->getJson($url)->assertForbidden();
        $this->getJson("{$url}/aulas")->assertForbidden();
        $this->registrar($usuario, $url, [
            'hora_inicio' => '07:00', 'hora_fin' => '11:00', 'id_aula' => $idAula,
        ])->assertForbidden();

        $this->otorgar($usuario, 'Listar', 'Allow');
        $this->getJson($url)->assertOk();
        $this->otorgar($usuario, 'Listar', 'Deny');
        $this->getJson($url)->assertForbidden();
        $this->assertDatabaseCount('Turno', 0);
    }

    private function registrar(User $usuario, string $url, array $datos)
    {
        return $this->actingAs($usuario, 'web')->postJson($url, $datos);
    }

    private function crearAula(string $nombre): int
    {
        return (int) DB::table('Aula')->insertGetId(['nombre' => $nombre], 'id_aula');
    }

    private function crearUsuarioConPermisos(array $acciones): User
    {
        $persona = DB::table('Persona')->insertGetId(['nombres' => 'Usuario', 'apellidos' => 'Prueba'], 'id_persona');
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
        });
        Schema::create('Usuario', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_usuario');
            $tabla->unsignedBigInteger('id_persona')->unique();
            $tabla->unsignedBigInteger('id_rol')->nullable();
            $tabla->string('nombre_usuario', 80)->unique();
            $tabla->string('correo_acceso', 180);
            $tabla->string('password_hash', 255);
            $tabla->string('estado', 20)->nullable();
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
        });
        Schema::create('Rol_Privilegio', function (Blueprint $tabla): void {
            $tabla->unsignedBigInteger('id_rol');
            $tabla->unsignedBigInteger('id_privilegio');
            $tabla->primary(['id_rol', 'id_privilegio']);
        });
        Schema::create('Horario', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_horario');
            $tabla->time('hora_inicio')->nullable();
            $tabla->time('hora_fin')->nullable();
        });
        Schema::create('Aula', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_aula');
            $tabla->string('nombre', 100)->nullable();
        });
        Schema::create('Turno', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_turno');
            $tabla->unsignedBigInteger('id_horario')->nullable();
            $tabla->unsignedBigInteger('id_aula')->nullable();
            $tabla->unique(['id_horario', 'id_aula']);
        });
        Schema::create('Oferta_Turno', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_oferta_turno');
            $tabla->unsignedBigInteger('id_oferta')->nullable();
            $tabla->unsignedBigInteger('id_turno')->nullable();
        });
        Schema::create('Designacion', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_designacion');
            $tabla->unsignedBigInteger('id_oferta_turno')->nullable();
        });
    }
}
