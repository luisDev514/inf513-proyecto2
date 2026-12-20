<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BusquedaGlobalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->crearEsquema();
    }

    protected function tearDown(): void
    {
        foreach ([
            'Rol_Privilegio', 'Privilegio', 'Accion', 'Funcionalidad', 'Usuario', 'Docente',
            'Carrera', 'Materia', 'Rol', 'Persona', 'Postulante', 'Postulacion',
            'Oferta_auxiliatura', 'Convocatoria', 'Oferta_Catedra', 'Oferta_Sala_Computo',
            'Tipo_Laboratorio',
        ] as $tabla) {
            Schema::dropIfExists($tabla);
        }

        parent::tearDown();
    }

    public function test_busca_por_nombre_normalizando_espacios_y_separa_los_tipos(): void
    {
        $usuario = $this->crearUsuario(['Usuarios' => ['Listar', 'Consultar'], 'Carreras' => ['Listar']]);
        $persona = $this->crearPersona('Ana', 'García');
        $this->crearCuenta($persona, 'ana.garcia');
        $this->crearPersona('Ana', 'García');
        DB::table('Docente')->insert(['id_persona' => $persona]);
        DB::table('Carrera')->insert(['codigo' => 'INF', 'nombre' => 'Ingeniería Ana García']);

        $respuesta = $this->actingAs($usuario, 'web')
            ->getJson('/api/busqueda-global?q=%20%20Ana%20%20%20Garc%C3%ADa%20%20')
            ->assertOk()
            ->assertJsonPath('meta.consulta', 'Ana García')
            ->assertJsonPath('data.0.tipo', 'usuarios')
            ->assertJsonPath('data.0.resultados.0.titulo', 'Ana García')
            ->assertJsonPath('data.0.resultados.0.ruta', '/usuarios?detalle=2')
            ->assertJsonPath('data.1.tipo', 'docentes')
            ->assertJsonPath('data.2.tipo', 'carreras');

        $this->assertArrayNotHasKey('correo', $respuesta->json('data.0.resultados.0'));
        $this->assertArrayNotHasKey('password', $respuesta->json('data.0.resultados.0'));

        $this->getJson('/api/busqueda-global?q=INF&tipo=carreras')->assertOk()
            ->assertJsonPath('data.0.resultados.0.detalle', 'Código INF');
    }

    public function test_rechaza_consultas_vacias_cortas_y_mayores_a_cien_caracteres(): void
    {
        $usuario = $this->crearUsuario([]);
        $this->actingAs($usuario, 'web')->getJson('/api/busqueda-global?q=%20%20')->assertUnprocessable()
            ->assertJsonValidationErrors('q');
        $this->getJson('/api/busqueda-global?q=a')->assertUnprocessable()->assertJsonValidationErrors('q');
        $this->getJson('/api/busqueda-global?q='.str_repeat('a', 101))
            ->assertUnprocessable()->assertJsonValidationErrors('q');
    }

    public function test_busqueda_requiere_sesion_y_categoria_privilegiada(): void
    {
        $this->getJson('/api/busqueda-global?q=ana')->assertUnauthorized();

        $usuario = $this->crearUsuario(['Usuarios' => ['Listar']]);
        $this->actingAs($usuario, 'web')
            ->getJson('/api/busqueda-global?q=ana&tipo=carreras')->assertForbidden();
    }

    public function test_el_efecto_deny_oculta_el_modulo_y_no_entrega_coincidencias(): void
    {
        $usuario = $this->crearUsuario(['Usuarios' => ['Listar', 'Deny:Listar']]);
        $persona = $this->crearPersona('Ana', 'García');
        $this->crearCuenta($persona, 'ana.garcia');

        $this->actingAs($usuario, 'web')->getJson('/api/busqueda-global?q=ana')
            ->assertOk()->assertJsonPath('data', [])->assertJsonPath('meta.total', 0);
        $this->getJson('/api/busqueda-global?q=ana&tipo=usuarios')->assertForbidden();
    }

    public function test_pagina_resultados_por_categoria_y_consulta_sin_coincidencias(): void
    {
        $usuario = $this->crearUsuario(['Carreras' => ['Listar']]);
        for ($indice = 1; $indice <= 17; $indice++) {
            DB::table('Carrera')->insert(['nombre' => "Carrera Prueba {$indice}"]);
        }

        $this->actingAs($usuario, 'web')->getJson('/api/busqueda-global?q=prueba&tipo=carreras&page=1')
            ->assertOk()->assertJsonCount(15, 'data.0.resultados')
            ->assertJsonPath('data.0.hay_mas', false)
            ->assertJsonPath('meta.ultima_pagina', 2)
            ->assertJsonPath('meta.total', 17);

        $this->getJson('/api/busqueda-global?q=no-existe')->assertOk()
            ->assertJsonPath('data', [])->assertJsonPath('meta.total', 0);
    }

    public function test_postulante_solo_puede_encontrar_sus_propias_postulaciones(): void
    {
        $usuario = $this->crearUsuario(['Postulaciones' => ['Listar']]);
        DB::table('Persona')->where('id_persona', $usuario->id_persona)->update([
            'nombres' => 'Ana',
            'apellidos' => 'Propia',
        ]);
        DB::table('Postulante')->insert(['id_persona' => $usuario->id_persona]);
        $otraPersona = $this->crearPersona('Ana', 'Otra');
        DB::table('Postulante')->insert(['id_persona' => $otraPersona]);
        $convocatoria = DB::table('Convocatoria')->insertGetId([
            'numero' => 4,
            'gestion' => 2026,
            'estado' => 'Publicada',
        ], 'id_convocatoria');
        $oferta = DB::table('Oferta_auxiliatura')->insertGetId([
            'id_convocatoria' => $convocatoria,
            'cantidad_plazas' => 1,
        ], 'id_oferta');
        $propia = DB::table('Postulacion')->insertGetId([
            'id_postulante' => $usuario->id_persona,
            'id_oferta' => $oferta,
            'estado_habilitacion' => 'Pendiente',
        ], 'id_postulacion');
        DB::table('Postulacion')->insert([
            'id_postulante' => $otraPersona,
            'id_oferta' => $oferta,
            'estado_habilitacion' => 'Habilitado',
        ]);

        $this->actingAs($usuario, 'web')->getJson('/api/busqueda-global?q=ana&tipo=postulaciones')
            ->assertOk()->assertJsonCount(1, 'data.0.resultados')
            ->assertJsonPath('data.0.resultados.0.id', $propia)
            ->assertJsonPath('data.0.resultados.0.ruta', '/mis-postulaciones');
    }

    /** @param array<string, list<string>> $permisos */
    private function crearUsuario(array $permisos): User
    {
        $persona = $this->crearPersona('Operador', 'Prueba');
        $rol = DB::table('Rol')->insertGetId(['nombre' => 'Rol '.uniqid()], 'id_rol');
        $usuario = User::query()->create([
            'id_persona' => $persona,
            'id_rol' => $rol,
            'nombre_usuario' => 'operador'.uniqid(),
            'correo_acceso' => 'operador'.uniqid().'@example.test',
            'password_hash' => Hash::make('ClaveSegura123'),
            'estado' => 'Habilitado',
        ]);

        foreach ($permisos as $funcionalidad => $acciones) {
            foreach ($acciones as $accion) {
                $efecto = str_starts_with($accion, 'Deny:') ? 'Deny' : 'Allow';
                $nombreAccion = str_replace('Deny:', '', $accion);
                $idFuncionalidad = DB::table('Funcionalidad')->insertGetId([
                    'nombre' => $funcionalidad,
                ], 'id_funcionalidad');
                $idAccion = DB::table('Accion')->insertGetId([
                    'nombre' => $nombreAccion,
                ], 'id_accion');
                $idPrivilegio = DB::table('Privilegio')->insertGetId([
                    'id_funcionalidad' => $idFuncionalidad,
                    'id_accion' => $idAccion,
                    'efecto' => $efecto,
                ], 'id_privilegio');
                DB::table('Rol_Privilegio')->insert([
                    'id_rol' => $rol,
                    'id_privilegio' => $idPrivilegio,
                ]);
            }
        }

        return $usuario;
    }

    private function crearPersona(string $nombres, string $apellidos): int
    {
        return (int) DB::table('Persona')->insertGetId([
            'nombres' => $nombres,
            'apellidos' => $apellidos,
        ], 'id_persona');
    }

    private function crearCuenta(int $persona, string $nombreUsuario): void
    {
        $rol = DB::table('Rol')->insertGetId([
            'nombre' => 'Postulante',
        ], 'id_rol');
        DB::table('Usuario')->insert([
            'id_persona' => $persona,
            'id_rol' => $rol,
            'nombre_usuario' => $nombreUsuario,
            'correo_acceso' => 'privado@example.test',
            'password_hash' => Hash::make('NoMostrar123'),
            'estado' => 'Habilitado',
        ]);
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
            $tabla->string('nombre')->nullable();
        });
        Schema::create('Usuario', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_usuario');
            $tabla->unsignedBigInteger('id_persona');
            $tabla->unsignedBigInteger('id_rol')->nullable();
            $tabla->string('nombre_usuario');
            $tabla->string('correo_acceso');
            $tabla->string('password_hash');
            $tabla->string('estado')->nullable();
        });
        Schema::create('Docente', function (Blueprint $tabla): void {
            $tabla->unsignedBigInteger('id_persona')->primary();
        });
        Schema::create('Carrera', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_carrera');
            $tabla->string('codigo')->nullable();
            $tabla->string('nombre');
        });
        Schema::create('Materia', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_materia');
            $tabla->string('codigo')->nullable();
            $tabla->string('nombre');
        });
        Schema::create('Postulante', function (Blueprint $tabla): void {
            $tabla->unsignedBigInteger('id_persona')->primary();
        });
        Schema::create('Convocatoria', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_convocatoria');
            $tabla->integer('numero')->nullable();
            $tabla->integer('gestion')->nullable();
            $tabla->string('estado')->nullable();
            $tabla->timestamp('fecha_apertura')->nullable();
            $tabla->timestamp('fecha_cierre')->nullable();
        });
        Schema::create('Oferta_auxiliatura', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_oferta');
            $tabla->unsignedBigInteger('id_convocatoria');
            $tabla->integer('cantidad_plazas')->nullable();
        });
        Schema::create('Oferta_Catedra', function (Blueprint $tabla): void {
            $tabla->unsignedBigInteger('id_oferta')->primary();
            $tabla->unsignedBigInteger('id_materia')->nullable();
        });
        Schema::create('Oferta_Sala_Computo', function (Blueprint $tabla): void {
            $tabla->unsignedBigInteger('id_oferta')->primary();
            $tabla->unsignedBigInteger('id_tipo_laboratorio')->nullable();
        });
        Schema::create('Tipo_Laboratorio', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_tipo_laboratorio');
            $tabla->string('nombre')->nullable();
        });
        Schema::create('Postulacion', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_postulacion');
            $tabla->unsignedBigInteger('id_postulante');
            $tabla->unsignedBigInteger('id_oferta');
            $tabla->string('estado_habilitacion')->nullable();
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
