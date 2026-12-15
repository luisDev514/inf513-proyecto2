<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PermisosNavegacionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->crearEsquema();
    }

    protected function tearDown(): void
    {
        foreach (['Rol_Privilegio', 'Privilegio', 'Accion', 'Funcionalidad', 'Docente', 'Usuario', 'Rol', 'Persona'] as $tabla) {
            Schema::dropIfExists($tabla);
        }

        parent::tearDown();
    }

    public function test_devuelve_permisos_efectivos_en_una_respuesta_y_deny_prevalece(): void
    {
        $this->getJson('/api/navegacion/permisos')->assertUnauthorized();

        $persona = DB::table('Persona')->insertGetId(['nombres' => 'Ana', 'apellidos' => 'Prueba'], 'id_persona');
        $rol = DB::table('Rol')->insertGetId(['nombre' => 'Administración'], 'id_rol');
        $usuario = User::query()->create([
            'id_persona' => $persona,
            'id_rol' => $rol,
            'nombre_usuario' => 'admin.prueba',
            'correo_acceso' => 'admin@example.test',
            'password_hash' => Hash::make('ClaveSegura123'),
            'estado' => 'Habilitado',
        ]);

        $this->asignarPrivilegio($rol, 'Usuarios', 'Listar', 'Allow');
        $this->asignarPrivilegio($rol, 'Usuarios', 'Editar', 'Allow');
        $this->asignarPrivilegio($rol, 'Usuarios', 'Editar', 'Deny');
        $this->asignarPrivilegio($rol, 'Carreras', 'Listar', 'Allow');
        DB::table('Docente')->insert(['id_persona' => $persona]);

        $this->actingAs($usuario, 'web')->getJson('/api/navegacion/permisos')
            ->assertOk()
            ->assertJsonPath('data.privilegios.Usuarios.Listar', true)
            ->assertJsonPath('data.privilegios.Usuarios.Editar', false)
            ->assertJsonPath('data.privilegios.Carreras.Listar', true)
            ->assertJsonPath('data.es_docente', true);
    }

    private function asignarPrivilegio(int $rol, string $funcionalidad, string $accion, string $efecto): void
    {
        $idFuncionalidad = DB::table('Funcionalidad')->insertGetId(['nombre' => $funcionalidad], 'id_funcionalidad');
        $idAccion = DB::table('Accion')->insertGetId(['nombre' => $accion], 'id_accion');
        $privilegio = DB::table('Privilegio')->insertGetId([
            'id_funcionalidad' => $idFuncionalidad,
            'id_accion' => $idAccion,
            'efecto' => $efecto,
        ], 'id_privilegio');

        DB::table('Rol_Privilegio')->insert(['id_rol' => $rol, 'id_privilegio' => $privilegio]);
    }

    private function crearEsquema(): void
    {
        Schema::create('Persona', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_persona');
            $tabla->string('nombres')->nullable();
            $tabla->string('apellidos')->nullable();
        });
        Schema::create('Rol', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_rol');
            $tabla->string('nombre');
        });
        Schema::create('Usuario', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_usuario');
            $tabla->unsignedBigInteger('id_persona');
            $tabla->unsignedBigInteger('id_rol');
            $tabla->string('nombre_usuario');
            $tabla->string('correo_acceso');
            $tabla->string('password_hash');
            $tabla->string('estado');
        });
        Schema::create('Docente', function (Blueprint $tabla): void {
            $tabla->unsignedBigInteger('id_persona');
        });
        Schema::create('Funcionalidad', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_funcionalidad');
            $tabla->string('nombre');
        });
        Schema::create('Accion', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_accion');
            $tabla->string('nombre');
        });
        Schema::create('Privilegio', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_privilegio');
            $tabla->unsignedBigInteger('id_funcionalidad');
            $tabla->unsignedBigInteger('id_accion');
            $tabla->string('efecto');
        });
        Schema::create('Rol_Privilegio', function (Blueprint $tabla): void {
            $tabla->unsignedBigInteger('id_rol');
            $tabla->unsignedBigInteger('id_privilegio');
        });
    }
}
