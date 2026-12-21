<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ResultadosCu6Test extends TestCase
{
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearEsquema();
        $this->admin = $this->crearUsuario('admin@example.test', [
            ['Resultados', 'Listar'], ['Resultados', 'Calcular'], ['Resultados', 'Publicar'],
            ['Designaciones', 'Listar'], ['Designaciones', 'Registrar'],
        ]);
    }

    protected function tearDown(): void
    {
        foreach (['Carrera_materia', 'Carrera', 'Designacion', 'Oferta_Turno', 'Turno', 'Horario', 'Aula', 'Ejecucion_Calculo_Resultados', 'Evaluacion', 'Asignacion_Evaluador', 'Area_Oferta', 'Area_conocimiento', 'Oferta_Sala_Computo', 'Oferta_Catedra', 'Materia', 'Tipo_Laboratorio', 'Postulacion', 'Oferta_auxiliatura', 'Convocatoria', 'Postulante', 'Rol_Privilegio', 'Privilegio', 'Accion', 'Funcionalidad', 'Usuario', 'Persona', 'Rol'] as $table) {
            Schema::dropIfExists($table);
        }
        parent::tearDown();
    }

    public function test_calcula_resultados_excluye_no_habilitados_y_genera_ranking_con_empates_visibles(): void
    {
        [$call, $offer, $assignment] = $this->catedra(3);
        $first = $this->postulacion($offer, 'Habilitado', 20, 80);
        $second = $this->postulacion($offer, 'Habilitado', 30, 50);
        $third = $this->postulacion($offer, 'Habilitado', 30, 50);
        $rejected = $this->postulacion($offer, 'Rechazado', 40, 100);

        $this->actingAs($this->admin, 'web')
            ->postJson("/api/resultados/ofertas/{$offer}/calcular")
            ->assertOk()->assertJsonPath('data.procesadas', 3);
        $this->assertDatabaseHas('Postulacion', ['id_postulacion' => $first, 'puntaje_examen' => 48, 'puntaje_final' => 68]);
        $this->assertDatabaseHas('Postulacion', ['id_postulacion' => $rejected, 'puntaje_final' => null]);

        $ranking = $this->getJson("/api/resultados/ofertas/{$offer}")->assertOk()
            ->assertJsonPath('data.completo', true)
            ->assertJsonPath('data.ranking.0.id_postulacion', $first)
            ->assertJsonPath('data.ranking.0.puesto', 1)
            ->assertJsonPath('data.ranking.1.puntaje_final', 60)
            ->assertJsonPath('data.ranking.1.puesto', 2)
            ->assertJsonPath('data.ranking.2.puesto', 2)
            ->assertJsonCount(1, 'data.empates');
        $this->assertSame([$second, $third], $ranking->json('data.empates.0.id_postulaciones'));
        $this->assertDatabaseHas('Ejecucion_Calculo_Resultados', ['id_convocatoria' => $call, 'id_usuario' => $this->admin->id_usuario, 'estado' => 'Completado']);
    }

    public function test_no_calcula_si_meritos_o_examen_estan_pendientes(): void
    {
        [, $offer] = $this->catedra(1);
        $post = $this->postulacion($offer, 'Habilitado', null, null);
        $this->actingAs($this->admin, 'web')->postJson("/api/resultados/ofertas/{$offer}/calcular")
            ->assertStatus(409)->assertJsonPath('pendientes.0.id_postulacion', $post)
            ->assertJsonPath('pendientes.0.meritos_pendientes', true)
            ->assertJsonPath('pendientes.0.evaluaciones_pendientes', true);
        $this->assertDatabaseHas('Postulacion', ['id_postulacion' => $post, 'puntaje_final' => null]);
        $this->assertDatabaseCount('Ejecucion_Calculo_Resultados', 0);
    }

    public function test_publicacion_designacion_cupo_y_prevencion_de_duplicados(): void
    {
        [$call, $offer] = $this->catedra(1);
        $post = $this->postulacion($offer, 'Habilitado', 25, 70);
        $another = $this->postulacion($offer, 'Habilitado', 20, 50);
        $this->actingAs($this->admin, 'web')->postJson("/api/resultados/ofertas/{$offer}/calcular")->assertOk();
        $this->postJson("/api/resultados/convocatorias/{$call}/publicar")->assertOk();
        $this->postJson('/api/resultados/designaciones', ['id_postulacion' => $post])->assertCreated();
        $this->postJson('/api/resultados/designaciones', ['id_postulacion' => $post])->assertStatus(409);

        $this->postJson('/api/resultados/designaciones', ['id_postulacion' => $another])->assertStatus(409);
        $this->postJson("/api/resultados/ofertas/{$offer}/calcular")->assertOk();
    }

    public function test_finalizacion_actualiza_estado_y_conserva_fecha_existente(): void
    {
        [$call, $offer] = $this->catedra(1);
        $this->postulacion($offer, 'Habilitado', 25, 70);
        $this->actingAs($this->admin, 'web')->postJson("/api/resultados/ofertas/{$offer}/calcular")->assertOk();
        $this->postJson("/api/resultados/convocatorias/{$call}/publicar")->assertOk();
        $fechaFinalizacion = now()->subHour()->startOfSecond();
        DB::table('Convocatoria')->where('id_convocatoria', $call)->update([
            'estado' => 'En evaluación',
            'fecha_finalizacion' => $fechaFinalizacion,
        ]);

        $this->postJson("/api/resultados/convocatorias/{$call}/finalizar")->assertOk();

        $this->assertDatabaseHas('Convocatoria', [
            'id_convocatoria' => $call,
            'estado' => 'Finalizada',
            'fecha_finalizacion' => $fechaFinalizacion,
        ]);
        $this->getJson("/api/resultados/ofertas/{$offer}")->assertOk()->assertJsonPath('data.convocatoria.estado', 'Finalizada');
    }

    public function test_requiere_privilegio_para_calcular(): void
    {
        [, $offer] = $this->catedra(1);
        $sinPermiso = $this->crearUsuario('sinpermiso@example.test', []);
        $this->actingAs($sinPermiso, 'web')->postJson("/api/resultados/ofertas/{$offer}/calcular")->assertForbidden();
    }

    public function test_baja_logica_de_designacion_con_justificacion_y_usuario_responsable(): void
    {
        [, $offer] = $this->catedra(1);
        $post = $this->postulacion($offer, 'Habilitado', 25, 70);
        $this->actingAs($this->admin, 'web')->postJson("/api/resultados/ofertas/{$offer}/calcular")->assertOk();
        $this->postJson('/api/resultados/convocatorias/'.DB::table('Oferta_auxiliatura')->where('id_oferta', $offer)->value('id_convocatoria').'/publicar')
            ->assertOk();
        $id = $this->postJson('/api/resultados/designaciones', ['id_postulacion' => $post])->assertCreated()->json('data.id_designacion');

        $this->deleteJson("/api/resultados/designaciones/{$id}", ['justificacion' => 'Corrección autorizada de la designación.'])
            ->assertOk()->assertJsonPath('data.eliminado', true);
        $this->assertDatabaseHas('Designacion', [
            'id_designacion' => $id,
            'eliminado' => true,
            'id_usuario_eliminacion' => $this->admin->id_usuario,
            'justificacion_eliminacion' => 'Corrección autorizada de la designación.',
        ]);
    }

    private function crearEsquema(): void
    {
        Schema::create('Persona', function (Blueprint $t): void {
            $t->bigIncrements('id_persona');
            $t->string('nombres')->nullable();
            $t->string('apellidos')->nullable();
        });
        Schema::create('Rol', function (Blueprint $t): void {
            $t->bigIncrements('id_rol');
            $t->string('nombre');
        });
        Schema::create('Usuario', function (Blueprint $t): void {
            $t->bigIncrements('id_usuario');
            $t->unsignedBigInteger('id_persona');
            $t->unsignedBigInteger('id_rol');
            $t->string('nombre_usuario');
            $t->string('correo_acceso');
            $t->string('password_hash');
            $t->string('estado');
        });
        Schema::create('Funcionalidad', function (Blueprint $t): void {
            $t->bigIncrements('id_funcionalidad');
            $t->string('nombre');
        });
        Schema::create('Accion', function (Blueprint $t): void {
            $t->bigIncrements('id_accion');
            $t->string('nombre');
        });
        Schema::create('Privilegio', function (Blueprint $t): void {
            $t->bigIncrements('id_privilegio');
            $t->unsignedBigInteger('id_funcionalidad');
            $t->unsignedBigInteger('id_accion');
            $t->string('efecto');
        });
        Schema::create('Rol_Privilegio', function (Blueprint $t): void {
            $t->unsignedBigInteger('id_rol');
            $t->unsignedBigInteger('id_privilegio');
        });
        Schema::create('Convocatoria', function (Blueprint $t): void {
            $t->bigIncrements('id_convocatoria');
            $t->unsignedSmallInteger('numero')->nullable();
            $t->unsignedSmallInteger('gestion')->nullable();
            $t->string('estado')->nullable();
            $t->timestamp('fecha_inicio_evaluacion')->nullable();
            $t->timestamp('fecha_publicacion_resultados')->nullable();
            $t->timestamp('fecha_finalizacion')->nullable();
        });
        Schema::create('Oferta_auxiliatura', function (Blueprint $t): void {
            $t->bigIncrements('id_oferta');
            $t->unsignedBigInteger('id_convocatoria');
            $t->unsignedSmallInteger('cantidad_plazas');
        });
        Schema::create('Materia', function (Blueprint $t): void {
            $t->bigIncrements('id_materia');
            $t->string('nombre')->nullable();
        });
        Schema::create('Carrera', function (Blueprint $t): void {
            $t->bigIncrements('id_carrera');
            $t->string('codigo', 30)->nullable()->unique();
            $t->string('nombre')->nullable();
        });
        Schema::create('Carrera_materia', function (Blueprint $t): void {
            $t->unsignedBigInteger('id_carrera');
            $t->unsignedBigInteger('id_materia');
        });
        Schema::create('Tipo_Laboratorio', function (Blueprint $t): void {
            $t->bigIncrements('id_tipo_laboratorio');
            $t->string('nombre')->nullable();
        });
        Schema::create('Oferta_Catedra', function (Blueprint $t): void {
            $t->unsignedBigInteger('id_oferta')->primary();
            $t->unsignedBigInteger('id_materia');
        });
        Schema::create('Oferta_Sala_Computo', function (Blueprint $t): void {
            $t->unsignedBigInteger('id_oferta')->primary();
            $t->unsignedBigInteger('id_tipo_laboratorio');
        });
        Schema::create('Area_conocimiento', function (Blueprint $t): void {
            $t->bigIncrements('id_area_conocimiento');
            $t->string('nombre')->nullable();
        });
        Schema::create('Area_Oferta', function (Blueprint $t): void {
            $t->bigIncrements('id_area_oferta');
            $t->unsignedBigInteger('id_oferta');
            $t->unsignedBigInteger('id_area_conocimiento')->nullable();
            $t->decimal('ponderacion', 5, 2);
        });
        Schema::create('Postulante', function (Blueprint $t): void {
            $t->unsignedBigInteger('id_persona')->primary();
        });
        Schema::create('Postulacion', function (Blueprint $t): void {
            $t->bigIncrements('id_postulacion');
            $t->unsignedBigInteger('id_postulante');
            $t->unsignedBigInteger('id_oferta');
            $t->string('estado_habilitacion')->nullable();
            $t->decimal('puntaje_meritos', 5, 2)->nullable();
            $t->decimal('puntaje_examen', 5, 2)->nullable();
            $t->decimal('puntaje_final', 5, 2)->nullable();
        });
        Schema::create('Asignacion_Evaluador', function (Blueprint $t): void {
            $t->bigIncrements('id_asignacion_evaluador');
            $t->unsignedBigInteger('id_oferta');
            $t->unsignedBigInteger('id_area_oferta')->nullable();
            $t->unsignedBigInteger('id_docente_titular');
            $t->unsignedBigInteger('id_docente_suplente')->nullable();
        });
        Schema::create('Evaluacion', function (Blueprint $t): void {
            $t->bigIncrements('id_evaluacion');
            $t->unsignedBigInteger('id_postulacion');
            $t->unsignedBigInteger('id_asignacion_evaluador');
            $t->decimal('calificacion', 5, 2)->nullable();
        });
        Schema::create('Ejecucion_Calculo_Resultados', function (Blueprint $t): void {
            $t->bigIncrements('id_ejecucion');
            $t->unsignedBigInteger('id_convocatoria');
            $t->unsignedBigInteger('id_usuario');
            $t->timestamp('fecha_ejecucion');
            $t->string('estado');
        });
        Schema::create('Designacion', function (Blueprint $t): void {
            $t->bigIncrements('id_designacion');
            $t->unsignedBigInteger('id_postulacion')->unique();
            $t->unsignedBigInteger('id_oferta_turno')->nullable();
            $t->date('fecha_inicio')->nullable();
            $t->date('fecha_fin')->nullable();
            $t->boolean('eliminado')->nullable();
            $t->timestamp('fecha_eliminacion')->nullable();
            $t->text('justificacion_eliminacion')->nullable();
            $t->unsignedBigInteger('id_usuario_designacion')->nullable();
            $t->unsignedBigInteger('id_usuario_eliminacion')->nullable();
        });
        Schema::create('Oferta_Turno', function (Blueprint $t): void {
            $t->bigIncrements('id_oferta_turno');
            $t->unsignedBigInteger('id_oferta');
            $t->unsignedBigInteger('id_turno');
        });
        Schema::create('Turno', function (Blueprint $t): void {
            $t->bigIncrements('id_turno');
            $t->unsignedBigInteger('id_horario')->nullable();
            $t->unsignedBigInteger('id_aula')->nullable();
        });
        Schema::create('Horario', function (Blueprint $t): void {
            $t->bigIncrements('id_horario');
            $t->time('hora_inicio')->nullable();
            $t->time('hora_fin')->nullable();
        });
        Schema::create('Aula', function (Blueprint $t): void {
            $t->bigIncrements('id_aula');
            $t->string('nombre')->nullable();
        });
    }

    protected function crearUsuario(string $email, array $privileges): User
    {
        $person = DB::table('Persona')->insertGetId(['nombres' => 'Prueba', 'apellidos' => 'CU6'], 'id_persona');
        $role = DB::table('Rol')->insertGetId(['nombre' => $email], 'id_rol');
        $user = User::query()->create(['id_persona' => $person, 'id_rol' => $role, 'nombre_usuario' => $email,
            'correo_acceso' => $email, 'password_hash' => Hash::make('Test12345'), 'estado' => 'Habilitado']);
        foreach ($privileges as [$function, $action]) {
            $f = DB::table('Funcionalidad')->insertGetId(['nombre' => $function], 'id_funcionalidad');
            $a = DB::table('Accion')->insertGetId(['nombre' => $action], 'id_accion');
            $p = DB::table('Privilegio')->insertGetId(['id_funcionalidad' => $f, 'id_accion' => $a, 'efecto' => 'Allow'], 'id_privilegio');
            DB::table('Rol_Privilegio')->insert(['id_rol' => $role, 'id_privilegio' => $p]);
        }

        return $user;
    }

    protected function catedra(int $plazas): array
    {
        $call = DB::table('Convocatoria')->insertGetId([
            'numero' => 1,
            'gestion' => 2026,
            'fecha_inicio_evaluacion' => now()->subMinute(),
            'fecha_publicacion_resultados' => now()->addDay(),
        ], 'id_convocatoria');
        $offer = DB::table('Oferta_auxiliatura')->insertGetId(['id_convocatoria' => $call, 'cantidad_plazas' => $plazas], 'id_oferta');
        $materia = DB::table('Materia')->insertGetId(['nombre' => 'Materia CU6'], 'id_materia');
        DB::table('Oferta_Catedra')->insert(['id_oferta' => $offer, 'id_materia' => $materia]);
        $assignment = DB::table('Asignacion_Evaluador')->insertGetId(['id_oferta' => $offer, 'id_docente_titular' => 99], 'id_asignacion_evaluador');

        return [$call, $offer, $assignment];
    }

    protected function postulacion(int $offer, string $status, ?float $merit, ?float $grade): int
    {
        $person = DB::table('Persona')->insertGetId(['nombres' => 'Postulante '.$offer, 'apellidos' => 'Prueba'], 'id_persona');
        DB::table('Postulante')->insert(['id_persona' => $person]);
        $id = DB::table('Postulacion')->insertGetId(['id_oferta' => $offer, 'id_postulante' => $person,
            'estado_habilitacion' => $status, 'puntaje_meritos' => $merit], 'id_postulacion');
        if ($grade !== null) {
            $assignment = DB::table('Asignacion_Evaluador')->where('id_oferta', $offer)->value('id_asignacion_evaluador');
            DB::table('Evaluacion')->insert(['id_postulacion' => $id, 'id_asignacion_evaluador' => $assignment, 'calificacion' => $grade]);
        }

        return (int) $id;
    }
}
