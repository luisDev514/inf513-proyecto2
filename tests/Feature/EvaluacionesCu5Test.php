<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EvaluacionesCu5Test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->crearEsquema();
    }

    protected function tearDown(): void
    {
        foreach (['Reprogramacion_Evaluacion', 'Designacion', 'Verificacion_Requisito', 'Auditoria_Calificacion', 'Evaluacion', 'Asignacion_Evaluador', 'Area_Oferta', 'Area_conocimiento', 'Oferta_Sala_Computo', 'Oferta_Catedra', 'Postulacion', 'Documento_Postulacion', 'Tipo_Documento', 'Oferta_auxiliatura', 'Convocatoria', 'Docente', 'Postulante', 'Materia', 'Tipo_Laboratorio', 'Rol_Privilegio', 'Privilegio', 'Accion', 'Funcionalidad', 'Usuario', 'Persona', 'Rol'] as $table) {
            Schema::dropIfExists($table);
        }
        parent::tearDown();
    }

    public function test_calcula_examen_de_catedra_al_60_por_ciento_y_registra_una_vez(): void
    {
        [$teacher, $offer] = $this->docenteConOferta('Catedra');
        $postulacion = $this->postulacion($offer, 'Habilitado');
        $assignment = $this->asignacion($offer, $teacher);
        $this->assertSame((int) $teacher->id_persona, (int) DB::table('Asignacion_Evaluador')->where('id_asignacion_evaluador', $assignment)->value('id_docente_titular'));

        $this->actingAs($teacher, 'web')
            ->postJson("/api/evaluaciones/postulaciones/{$postulacion}/asignaciones/{$assignment}/calificacion", ['calificacion' => 80])
            ->assertCreated()->assertJsonPath('data.puntaje_examen', 48)->assertJsonPath('data.examen_completo', true);
        $this->assertDatabaseHas('Postulacion', ['id_postulacion' => $postulacion, 'puntaje_examen' => 48]);
        $this->postJson("/api/evaluaciones/postulaciones/{$postulacion}/asignaciones/{$assignment}/calificacion", ['calificacion' => 81])
            ->assertStatus(409);
    }

    public function test_calcula_sala_de_computo_con_areas_ponderadas_y_no_toma_pendiente_como_cero(): void
    {
        [$teacher, $offer] = $this->docenteConOferta('Sala');
        $postulacion = $this->postulacion($offer, 'Habilitado');
        $areaUno = DB::table('Area_Oferta')->insertGetId(['id_oferta' => $offer, 'ponderacion' => 70], 'id_area_oferta');
        $areaDos = DB::table('Area_Oferta')->insertGetId(['id_oferta' => $offer, 'ponderacion' => 30], 'id_area_oferta');
        $assignmentUno = $this->asignacion($offer, $teacher, $areaUno);
        $assignmentDos = $this->asignacion($offer, $teacher, $areaDos);

        $this->actingAs($teacher, 'web')
            ->postJson("/api/evaluaciones/postulaciones/{$postulacion}/asignaciones/{$assignmentUno}/calificacion", ['calificacion' => 80])
            ->assertCreated()->assertJsonPath('data.examen_completo', false)->assertJsonPath('data.puntaje_examen', null);
        $this->assertDatabaseHas('Postulacion', ['id_postulacion' => $postulacion, 'puntaje_examen' => null]);
        $this->postJson("/api/evaluaciones/postulaciones/{$postulacion}/asignaciones/{$assignmentDos}/calificacion", ['calificacion' => 50])
            ->assertCreated()->assertJsonPath('data.examen_completo', true)->assertJsonPath('data.puntaje_examen', 42.6);
    }

    public function test_rechaza_docente_ajeno_y_postulante_no_habilitado(): void
    {
        [$teacher, $offer] = $this->docenteConOferta('Catedra');
        $other = $this->crearDocente('ajeno@example.test');
        $assignment = $this->asignacion($offer, $teacher);
        $qualified = $this->postulacion($offer, 'Habilitado');
        $notQualified = $this->postulacion($offer, 'Rechazado');
        $this->actingAs($other, 'web')->postJson("/api/evaluaciones/postulaciones/{$qualified}/asignaciones/{$assignment}/calificacion", ['calificacion' => 70])
            ->assertForbidden();
        $this->actingAs($teacher, 'web')->postJson("/api/evaluaciones/postulaciones/{$notQualified}/asignaciones/{$assignment}/calificacion", ['calificacion' => 70])
            ->assertStatus(409);
    }

    public function test_programa_evaluacion_y_luego_registra_calificacion_sobre_el_mismo_registro(): void
    {
        [$teacher, $offer] = $this->docenteConOferta('Catedra');
        $postulacion = $this->postulacion($offer, 'Habilitado');
        $assignment = $this->asignacion($offer, $teacher);
        $when = now()->addDay()->format('Y-m-d H:i:s');

        $this->actingAs($teacher, 'web')
            ->postJson("/api/evaluaciones/postulaciones/{$postulacion}/asignaciones/{$assignment}/programacion", ['fecha_programada' => $when])
            ->assertCreated();
        $this->postJson("/api/evaluaciones/postulaciones/{$postulacion}/asignaciones/{$assignment}/programacion", ['fecha_programada' => $when])
            ->assertStatus(409);
        $this->postJson("/api/evaluaciones/postulaciones/{$postulacion}/asignaciones/{$assignment}/calificacion", ['calificacion' => 80])
            ->assertCreated();
        $this->assertDatabaseCount('Evaluacion', 1);
        $this->assertDatabaseHas('Evaluacion', ['id_postulacion' => $postulacion, 'fecha_programada' => $when, 'calificacion' => 80]);
    }

    public function test_evidencia_de_examen_se_guarda_en_privado_y_solo_la_consulta_el_evaluador_asignado(): void
    {
        [$teacher, $offer] = $this->docenteConOferta('Catedra');
        $other = $this->crearDocente('otro@example.test');
        $this->assertNotSame((int) $teacher->id_persona, (int) $other->id_persona);
        $postulacion = $this->postulacion($offer, 'Habilitado');
        $assignment = $this->asignacion($offer, $teacher);
        $response = $this->actingAs($teacher, 'web')->post(
            "/api/evaluaciones/postulaciones/{$postulacion}/asignaciones/{$assignment}/calificacion",
            ['calificacion' => 78, 'evidencia_examen' => UploadedFile::fake()->create('evidencia.pdf', 20, 'application/pdf')],
            ['Accept' => 'application/json'],
        );
        $response->assertCreated();
        $evaluation = $response->json('data.id_evaluacion');
        $path = DB::table('Evaluacion')->where('id_evaluacion', $evaluation)->value('evidencia_examen');
        $this->assertNotEmpty($path);
        Storage::disk('local')->assertExists($path);
        $this->get("/api/evaluaciones/{$evaluation}/evidencia")->assertOk();
        $this->app['auth']->forgetGuards();
        $this->actingAs($other, 'web');
        $this->get("/api/evaluaciones/{$evaluation}/evidencia")->assertForbidden();
    }

    public function test_registra_meritos_solo_con_formulario_y_reutiliza_puntaje_en_la_convocatoria(): void
    {
        $responsable = $this->crearDocente('meritos@example.test');
        $this->otorgar($responsable, 'Meritos', 'Listar');
        $this->otorgar($responsable, 'Meritos', 'Registrar');
        $call = DB::table('Convocatoria')->insertGetId([], 'id_convocatoria');
        DB::table('Convocatoria')->where('id_convocatoria', $call)->update(['fecha_publicacion_resultados' => now()->addHour()]);
        $offerA = DB::table('Oferta_auxiliatura')->insertGetId(['id_convocatoria' => $call], 'id_oferta');
        $offerB = DB::table('Oferta_auxiliatura')->insertGetId(['id_convocatoria' => $call], 'id_oferta');
        $applicant = DB::table('Persona')->insertGetId([], 'id_persona');
        DB::table('Postulante')->insert(['id_persona' => $applicant]);
        $postA = $this->postulacion($offerA, 'Habilitado', $applicant);
        $postB = $this->postulacion($offerB, 'Habilitado', $applicant);
        $type = DB::table('Tipo_Documento')->insertGetId(['nombre' => 'Formulario oficial de méritos'], 'id_tipo_documento');
        $path = 'expedientes/formulario.pdf';
        Storage::disk('local')->put($path, 'formulario');
        DB::table('Documento_Postulacion')->insert([
            'id_postulante' => $applicant,
            'id_convocatoria' => $call,
            'id_tipo_documento' => $type,
            'archivo' => $path,
        ]);

        $this->actingAs($responsable, 'web')->get("/api/evaluaciones/meritos/{$postA}/formulario")->assertOk();
        $this->getJson("/api/evaluaciones/meritos/{$postA}")->assertOk()->assertJsonPath('data.resultados_publicados', false);
        $this->patchJson("/api/evaluaciones/meritos/{$postA}", ['puntaje_meritos' => 35.5])->assertOk();
        $this->assertDatabaseHas('Postulacion', ['id_postulacion' => $postA, 'puntaje_meritos' => 35.5]);
        $this->assertDatabaseHas('Postulacion', ['id_postulacion' => $postB, 'puntaje_meritos' => 35.5]);
        $this->patchJson("/api/evaluaciones/meritos/{$postA}", ['puntaje_meritos' => 40.01])->assertUnprocessable();
    }

    public function test_asignacion_de_catedra_es_por_oferta_y_no_admite_duplicados(): void
    {
        [$titular, $offer] = $this->docenteConOferta('Catedra');
        $call = DB::table('Oferta_auxiliatura')->where('id_oferta', $offer)->value('id_convocatoria');
        DB::table('Convocatoria')->where('id_convocatoria', $call)->update(['numero' => 3, 'gestion' => 2027]);
        $manager = $this->crearDocente('asignador@example.test');
        $this->otorgar($manager, 'Evaluaciones', 'Asignar');
        $payload = [
            'id_oferta' => $offer,
            'id_area_oferta' => null,
            'id_docente_titular' => $titular->id_persona,
            'id_docente_suplente' => null,
        ];
        $this->actingAs($manager, 'web')->postJson('/api/evaluaciones/asignaciones', $payload)->assertCreated();
        $this->otorgar($manager, 'Evaluaciones', 'Listar');
        $this->getJson('/api/evaluaciones/asignaciones')->assertOk()->assertJsonPath('data.0.convocatoria', '3 / 2027');
        $this->postJson('/api/evaluaciones/asignaciones', $payload)->assertStatus(409);
        $area = DB::table('Area_Oferta')->insertGetId(['id_oferta' => $offer, 'ponderacion' => 100], 'id_area_oferta');
        $payload['id_area_oferta'] = $area;
        $this->postJson('/api/evaluaciones/asignaciones', $payload)->assertUnprocessable();
    }

    protected function crearEsquema(): void
    {
        Schema::create('Persona', fn (Blueprint $t) => $t->bigIncrements('id_persona'));
        Schema::create('Rol', function (Blueprint $t): void {
            $t->bigIncrements('id_rol');
            $t->string('nombre')->unique();
        });
        Schema::create('Usuario', function (Blueprint $t): void {
            $t->bigIncrements('id_usuario');
            $t->unsignedBigInteger('id_persona');
            $t->unsignedBigInteger('id_rol');
            $t->string('nombre_usuario');
            $t->string('correo_acceso');
            $t->string('password_hash');
            $t->string('estado')->nullable();
        });
        Schema::create('Docente', function (Blueprint $t): void {
            $t->unsignedBigInteger('id_persona')->primary();
        });
        Schema::create('Postulante', function (Blueprint $t): void {
            $t->unsignedBigInteger('id_persona')->primary();
        });
        Schema::create('Tipo_Documento', function (Blueprint $t): void {
            $t->bigIncrements('id_tipo_documento');
            $t->string('nombre');
        });
        Schema::create('Documento_Postulacion', function (Blueprint $t): void {
            $t->bigIncrements('id_documento');
            $t->unsignedBigInteger('id_postulante');
            $t->unsignedBigInteger('id_convocatoria');
            $t->unsignedBigInteger('id_tipo_documento');
            $t->string('archivo');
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
            $t->integer('numero')->nullable();
            $t->smallInteger('gestion')->nullable();
            $t->string('estado')->nullable();
            $t->timestamp('fecha_publicacion_resultados')->nullable();
            $t->timestamp('fecha_finalizacion')->nullable();
        });
        Schema::create('Oferta_auxiliatura', function (Blueprint $t): void {
            $t->bigIncrements('id_oferta');
            $t->unsignedBigInteger('id_convocatoria');
            $t->integer('cantidad_plazas')->default(1);
        });
        Schema::create('Materia', function (Blueprint $t): void {
            $t->bigIncrements('id_materia');
            $t->string('nombre')->nullable();
        });
        Schema::create('Tipo_Laboratorio', function (Blueprint $t): void {
            $t->bigIncrements('id_tipo_laboratorio');
        });
        Schema::create('Oferta_Catedra', function (Blueprint $t): void {
            $t->unsignedBigInteger('id_oferta')->primary();
            $t->unsignedBigInteger('id_materia')->nullable();
        });
        Schema::create('Oferta_Sala_Computo', function (Blueprint $t): void {
            $t->unsignedBigInteger('id_oferta')->primary();
            $t->unsignedBigInteger('id_tipo_laboratorio')->nullable();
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
        Schema::create('Postulacion', function (Blueprint $t): void {
            $t->bigIncrements('id_postulacion');
            $t->unsignedBigInteger('id_postulante');
            $t->unsignedBigInteger('id_oferta');
            $t->string('estado_habilitacion')->nullable();
            $t->decimal('puntaje_meritos', 5, 2)->nullable();
            $t->decimal('puntaje_examen', 5, 2)->nullable();
            $t->decimal('puntaje_final', 5, 2)->nullable();
        });
        Schema::create('Verificacion_Requisito', function (Blueprint $t): void {
            $t->bigIncrements('id_verificacion');
            $t->unsignedBigInteger('id_postulacion');
            $t->string('estado')->nullable();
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
            $t->timestamp('fecha_programada')->nullable();
            $t->timestamp('fecha_realizacion')->nullable();
            $t->string('evidencia_examen', 500)->nullable();
            $t->decimal('calificacion', 5, 2)->nullable();
            $t->string('estado')->nullable();
            $t->unsignedBigInteger('id_docente_calificador')->nullable();
            $t->unsignedBigInteger('id_usuario_registro')->nullable();
            $t->unique(['id_postulacion', 'id_asignacion_evaluador']);
        });
        Schema::create('Reprogramacion_Evaluacion', function (Blueprint $t): void {
            $t->bigIncrements('id_reprogramacion');
            $t->unsignedBigInteger('id_evaluacion');
            $t->timestamp('fecha_anterior');
            $t->timestamp('fecha_nueva');
            $t->text('motivo');
            $t->timestamp('fecha_registro');
            $t->unsignedBigInteger('id_usuario');
        });
        Schema::create('Auditoria_Calificacion', function (Blueprint $t): void {
            $t->bigIncrements('id_auditoria');
            $t->unsignedBigInteger('id_evaluacion')->unique();
            $t->decimal('valor_anterior', 5, 2);
            $t->decimal('valor_nuevo', 5, 2);
            $t->text('justificacion');
            $t->timestamp('fecha');
            $t->unsignedBigInteger('id_usuario');
        });
        Schema::create('Designacion', function (Blueprint $t): void {
            $t->bigIncrements('id_designacion');
            $t->unsignedBigInteger('id_postulacion');
            $t->boolean('eliminado')->nullable();
        });
    }

    protected function crearDocente(string $email): User
    {
        $id = DB::table('Persona')->insertGetId([], 'id_persona');
        DB::table('Docente')->insert(['id_persona' => $id]);
        $role = DB::table('Rol')->insertGetId(['nombre' => 'evaluador-'.str_replace(['@', '.'], '-', $email)], 'id_rol');
        $user = User::query()->create(['id_persona' => $id, 'id_rol' => $role, 'nombre_usuario' => $email, 'correo_acceso' => $email, 'password_hash' => Hash::make('Test1234'), 'estado' => 'Habilitado']);
        $function = DB::table('Funcionalidad')->insertGetId(['nombre' => 'Evaluaciones'], 'id_funcionalidad');
        $action = DB::table('Accion')->insertGetId(['nombre' => 'Registrar'], 'id_accion');
        $privilege = DB::table('Privilegio')->insertGetId(['id_funcionalidad' => $function, 'id_accion' => $action, 'efecto' => 'Allow'], 'id_privilegio');
        DB::table('Rol_Privilegio')->insert(['id_rol' => $role, 'id_privilegio' => $privilege]);
        $listAction = DB::table('Accion')->insertGetId(['nombre' => 'Listar'], 'id_accion');
        $listPrivilege = DB::table('Privilegio')->insertGetId(['id_funcionalidad' => $function, 'id_accion' => $listAction, 'efecto' => 'Allow'], 'id_privilegio');
        DB::table('Rol_Privilegio')->insert(['id_rol' => $role, 'id_privilegio' => $listPrivilege]);

        return $user;
    }

    protected function docenteConOferta(string $tipo): array
    {
        $teacher = $this->crearDocente('docente@example.test');
        $call = DB::table('Convocatoria')->insertGetId([], 'id_convocatoria');
        $offer = DB::table('Oferta_auxiliatura')->insertGetId(['id_convocatoria' => $call], 'id_oferta');
        if ($tipo === 'Catedra') {
            $matter = DB::table('Materia')->insertGetId(['nombre' => 'Sistemas'], 'id_materia');
            DB::table('Oferta_Catedra')->insert(['id_oferta' => $offer, 'id_materia' => $matter]);
        } else {
            DB::table('Oferta_Sala_Computo')->insert(['id_oferta' => $offer]);
        }

        return [$teacher, $offer];
    }

    protected function asignacion(int $offer, User $teacher, ?int $area = null): int
    {
        return (int) DB::table('Asignacion_Evaluador')->insertGetId(['id_oferta' => $offer, 'id_area_oferta' => $area, 'id_docente_titular' => $teacher->id_persona], 'id_asignacion_evaluador');
    }

    protected function postulacion(int $offer, string $status, ?int $person = null): int
    {
        $person ??= DB::table('Persona')->insertGetId([], 'id_persona');
        if (! DB::table('Postulante')->where('id_persona', $person)->exists()) {
            DB::table('Postulante')->insert(['id_persona' => $person]);
        }

        return (int) DB::table('Postulacion')->insertGetId(['id_oferta' => $offer, 'id_postulante' => $person, 'estado_habilitacion' => $status], 'id_postulacion');
    }

    protected function otorgar(User $user, string $function, string $action): void
    {
        $idFunction = DB::table('Funcionalidad')->insertGetId(['nombre' => $function], 'id_funcionalidad');
        $idAction = DB::table('Accion')->insertGetId(['nombre' => $action], 'id_accion');
        $idPrivilege = DB::table('Privilegio')->insertGetId([
            'id_funcionalidad' => $idFunction,
            'id_accion' => $idAction,
            'efecto' => 'Allow',
        ], 'id_privilegio');
        DB::table('Rol_Privilegio')->insert(['id_rol' => $user->id_rol, 'id_privilegio' => $idPrivilege]);
    }
}
