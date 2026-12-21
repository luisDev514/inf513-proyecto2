<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PostulanteRoleSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostulacionesCu3Test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->crearEsquema();
    }

    protected function tearDown(): void
    {
        foreach ([
            'Verificacion_documento', 'Verificacion_Requisito', 'Documento_Postulacion',
            'Tipo_Documento', 'Convocatoria_Requisito', 'Requisito', 'Postulacion',
            'Oferta_Catedra', 'Oferta_Sala_Computo', 'Oferta_auxiliatura', 'Materia',
            'Tipo_Laboratorio', 'Convocatoria', 'Postulante', 'Usuario', 'Persona',
            'Rol_Privilegio', 'Privilegio', 'Accion', 'Funcionalidad', 'Rol',
        ] as $tabla) {
            Schema::dropIfExists($tabla);
        }

        parent::tearDown();
    }

    public function test_lista_solo_las_postulaciones_de_la_persona_autenticada(): void
    {
        $usuario = $this->crearUsuarioPostulante();
        $otroUsuario = $this->crearUsuarioPostulante('otro@example.test', $usuario->id_rol);
        $propia = $this->crearPostulacion((int) $usuario->id_persona, 'Materia propia');
        $ajena = $this->crearPostulacion((int) $otroUsuario->id_persona, 'Materia ajena');

        $this->actingAs($usuario, 'web')
            ->getJson('/api/postulaciones')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_postulacion', $propia)
            ->assertJsonPath('data.0.oferta.tipo', 'Cátedra')
            ->assertJsonPath('data.0.oferta.materia', 'Materia propia')
            ->assertJsonPath('data.0.estado_habilitacion', null)
            ->assertJsonMissing(['id_postulacion' => $ajena]);
    }

    public function test_requiere_privilegio_explicito_para_listar(): void
    {
        $usuario = $this->crearUsuarioPostulante('sin-privilegio@example.test', null, false);

        $this->actingAs($usuario, 'web')->getJson('/api/postulaciones')->assertForbidden();

        $this->getJson('/api/postulaciones/permisos')
            ->assertOk()
            ->assertJsonPath('data.listar', false);
    }

    public function test_rol_postulante_base_puede_consultar_y_cargar_documentos(): void
    {
        $this->seed(PostulanteRoleSeeder::class);
        $rol = (int) DB::table('Rol')->where('nombre', 'Postulante')->value('id_rol');
        $usuario = $this->crearUsuarioPostulante('postulante-base@example.test', $rol, false);
        $convocatoria = $this->crearConvocatoria();
        $requisito = DB::table('Convocatoria_Requisito')->insertGetId([
            'id_convocatoria' => $convocatoria,
            'nombre' => 'Documento de identidad',
            'tipo_aplicacion' => 'General',
            'tipo_acreditacion' => 'Documental',
        ], 'id_convocatoria_requisito');
        $oferta = $this->crearOferta($convocatoria, 'Materia uno');

        $this->actingAs($usuario, 'web')
            ->getJson('/api/postulaciones/permisos')
            ->assertOk()
            ->assertJsonPath('data.listar', true)
            ->assertJsonPath('data.registrar', true);

        $this->postJson('/api/postulaciones', ['id_oferta' => $oferta])->assertCreated();
        $this->post('/api/postulaciones/convocatorias/'.$convocatoria.'/documentos', [
            'id_convocatoria_requisito' => $requisito,
            'archivo' => UploadedFile::fake()->create('identidad.pdf', 20, 'application/pdf'),
        ])->assertCreated();
    }

    public function test_deny_prevalece_sobre_allow_al_listar_postulaciones(): void
    {
        $usuario = $this->crearUsuarioPostulante('denegado@example.test');
        $this->otorgar($usuario, 'Deny');

        $this->actingAs($usuario, 'web')->getJson('/api/postulaciones')->assertForbidden();
        $this->getJson('/api/postulaciones/permisos')
            ->assertOk()
            ->assertJsonPath('data.listar', false);
    }

    public function test_listado_personal_requiere_autenticacion(): void
    {
        $this->getJson('/api/postulaciones')->assertUnauthorized();
    }

    public function test_consulta_ofertas_abiertas_y_detalle_solo_para_postulantes(): void
    {
        $usuario = $this->crearUsuarioPostulante();
        $convocatoria = $this->crearConvocatoria();
        $oferta = $this->crearOferta($convocatoria, 'Sistemas Operativos');
        $cerrada = $this->crearConvocatoria(['fecha_cierre' => now()->subDay()]);
        $this->crearOferta($cerrada, 'Oferta cerrada');

        $this->actingAs($usuario, 'web')
            ->getJson('/api/postulaciones/ofertas')
            ->assertOk()
            ->assertJsonPath('data.0.id_oferta', $oferta)
            ->assertJsonPath('last_page', 1)
            ->assertJsonMissing(['descripcion' => 'Oferta cerrada']);

        $this->getJson("/api/postulaciones/ofertas/{$oferta}")
            ->assertOk()
            ->assertJsonPath('data.id_oferta', $oferta)
            ->assertJsonPath('data.tipo', 'Cátedra');
    }

    public function test_registra_postulaciones_y_reutiliza_documento_por_requisito_en_la_convocatoria(): void
    {
        $usuario = $this->crearUsuarioPostulante();
        $this->otorgar($usuario, 'Allow', 'Registrar');
        $convocatoria = $this->crearConvocatoria(['max_postulaciones' => 2]);
        $requisito = DB::table('Convocatoria_Requisito')->insertGetId([
            'id_convocatoria' => $convocatoria,
            'nombre' => 'Certificado academico',
            'tipo_aplicacion' => 'General',
            'tipo_acreditacion' => 'Documental',
        ], 'id_convocatoria_requisito');
        $primeraOferta = $this->crearOferta($convocatoria, 'Materia uno');
        $segundaOferta = $this->crearOferta($convocatoria, 'Materia dos');
        $this->actingAs($usuario, 'web');
        $primera = $this->postJson('/api/postulaciones', ['id_oferta' => $primeraOferta])
            ->assertCreated()->json('data.id_postulacion');
        $this->post('/api/postulaciones/convocatorias/'.$convocatoria.'/documentos', [
            'id_convocatoria_requisito' => $requisito,
            'archivo' => UploadedFile::fake()->create('certificado.pdf', 20, 'application/pdf'),
        ])->assertCreated();
        $this->postJson('/api/postulaciones', ['id_oferta' => $primeraOferta])->assertUnprocessable();
        $segunda = $this->postJson('/api/postulaciones', ['id_oferta' => $segundaOferta])
            ->assertCreated()->json('data.id_postulacion');

        $this->assertDatabaseHas('Verificacion_Requisito', ['id_postulacion' => $primera, 'id_convocatoria_requisito' => $requisito]);
        $this->assertDatabaseHas('Verificacion_Requisito', ['id_postulacion' => $segunda, 'id_convocatoria_requisito' => $requisito]);
        $documento = DB::table('Documento_Postulacion')->where('id_convocatoria', $convocatoria)
            ->where('id_postulante', $usuario->id_persona)->first();
        $verificaciones = DB::table('Verificacion_Requisito')->where('id_convocatoria_requisito', $requisito)->pluck('id_verificacion');
        $this->assertCount(2, $verificaciones);
        foreach ($verificaciones as $idVerificacion) {
            $this->assertDatabaseHas('Verificacion_documento', ['id_verificacion' => $idVerificacion, 'id_documento' => $documento->id_documento]);
        }
    }
    public function test_respeta_limite_y_periodo_de_postulacion(): void
    {
        $usuario = $this->crearUsuarioPostulante();
        $this->otorgar($usuario, 'Allow', 'Registrar');
        $convocatoria = $this->crearConvocatoria(['max_postulaciones' => 1]);
        $ofertaUno = $this->crearOferta($convocatoria, 'Materia uno');
        $ofertaDos = $this->crearOferta($convocatoria, 'Materia dos');
        DB::table('Convocatoria_Requisito')->insert([
            'id_convocatoria' => $convocatoria,
            'nombre' => 'Requisito general',
            'tipo_aplicacion' => 'General',
        ]);

        $this->actingAs($usuario, 'web')
            ->postJson('/api/postulaciones', ['id_oferta' => $ofertaUno])->assertCreated();
        $this->postJson('/api/postulaciones', ['id_oferta' => $ofertaDos])->assertStatus(409);

        $futura = $this->crearConvocatoria(['fecha_apertura' => now()->addDay()]);
        $ofertaFutura = $this->crearOferta($futura, 'Oferta futura');
        $this->postJson('/api/postulaciones', ['id_oferta' => $ofertaFutura])->assertStatus(409);
        $cerrada = $this->crearConvocatoria(['fecha_cierre' => now()->subDay()]);
        $ofertaCerrada = $this->crearOferta($cerrada, 'Oferta cerrada');
        $this->postJson('/api/postulaciones', ['id_oferta' => $ofertaCerrada])->assertStatus(409);
    }

    public function test_rechaza_postulacion_a_oferta_sin_requisitos_aplicables(): void
    {
        $usuario = $this->crearUsuarioPostulante();
        $this->otorgar($usuario, 'Allow', 'Registrar');
        $convocatoria = $this->crearConvocatoria();
        $oferta = $this->crearOferta($convocatoria, 'Sin requisitos');

        $this->actingAs($usuario, 'web')
            ->postJson('/api/postulaciones', ['id_oferta' => $oferta])
            ->assertStatus(409);
        $this->assertDatabaseCount('Postulacion', 0);
    }

    public function test_postulaciones_rechazadas_siguen_contando_para_el_maximo(): void
    {
        $usuario = $this->crearUsuarioPostulante();
        $this->otorgar($usuario, 'Allow', 'Registrar');
        $convocatoria = $this->crearConvocatoria(['max_postulaciones' => 1]);
        $ofertaRechazada = $this->crearOferta($convocatoria, 'Oferta rechazada');
        $nuevaOferta = $this->crearOferta($convocatoria, 'Oferta nueva');
        DB::table('Convocatoria_Requisito')->insert([
            'id_convocatoria' => $convocatoria,
            'nombre' => 'Requisito general',
            'tipo_aplicacion' => 'General',
            'tipo_acreditacion' => 'Documental',
        ]);
        DB::table('Postulacion')->insert([
            'id_postulante' => $usuario->id_persona,
            'id_oferta' => $ofertaRechazada,
            'estado_habilitacion' => 'Rechazado',
        ]);

        $this->actingAs($usuario, 'web')
            ->postJson('/api/postulaciones', ['id_oferta' => $nuevaOferta])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Alcanzó el máximo de postulaciones para esta convocatoria.');
        $this->assertDatabaseCount('Postulacion', 1);
    }

    public function test_asocia_documento_a_requisito_de_cada_postulacion_sin_registrar_revision(): void
    {
        $usuario = $this->crearUsuarioPostulante();
        $this->otorgar($usuario, 'Allow', 'Registrar');
        $convocatoria = $this->crearConvocatoria();
        $requisito = DB::table('Convocatoria_Requisito')->insertGetId([
            'id_convocatoria' => $convocatoria, 'nombre' => 'Acreditacion complementaria',
            'tipo_aplicacion' => 'General', 'tipo_acreditacion' => 'Documental',
        ], 'id_convocatoria_requisito');
        $ofertaUno = $this->crearOferta($convocatoria, 'Materia uno');
        $ofertaDos = $this->crearOferta($convocatoria, 'Materia dos');
        $this->actingAs($usuario, 'web')->postJson('/api/postulaciones', ['id_oferta' => $ofertaUno])->assertCreated();
        $this->postJson('/api/postulaciones', ['id_oferta' => $ofertaDos])->assertCreated();
        $this->post('/api/postulaciones/convocatorias/'.$convocatoria.'/documentos', [
            'id_convocatoria_requisito' => $requisito,
            'archivo' => UploadedFile::fake()->create('acreditacion.pdf', 20, 'application/pdf'),
        ])->assertCreated();
        $verificaciones = DB::table('Verificacion_Requisito')->where('id_convocatoria_requisito', $requisito)->get();
        $this->assertCount(2, $verificaciones);
        $documento = DB::table('Documento_Postulacion')->where('id_convocatoria', $convocatoria)->first();
        foreach ($verificaciones as $verificacion) {
            $this->assertDatabaseHas('Verificacion_documento', [
                'id_verificacion' => $verificacion->id_verificacion, 'id_documento' => $documento->id_documento,
            ]);
            $this->assertDatabaseHas('Verificacion_Requisito', [
                'id_verificacion' => $verificacion->id_verificacion, 'estado' => null,
                'fecha_verificacion' => null, 'id_usuario_responsable' => null,
            ]);
        }
    }

    public function test_documentos_son_privados_y_reutilizables_solo_en_la_misma_convocatoria(): void
    {
        $usuario = $this->crearUsuarioPostulante();
        $otro = $this->crearUsuarioPostulante('otro@example.test', $usuario->id_rol);
        $this->otorgar($usuario, 'Allow', 'Registrar');
        $convocatoria = $this->crearConvocatoria();
        $requisito = DB::table('Convocatoria_Requisito')->insertGetId([
            'id_convocatoria' => $convocatoria, 'nombre' => 'Formulario oficial de meritos',
            'tipo_aplicacion' => 'General', 'tipo_acreditacion' => 'Documental',
        ], 'id_convocatoria_requisito');
        $oferta = $this->crearOferta($convocatoria, 'Oferta propia');
        $this->actingAs($usuario, 'web')->postJson('/api/postulaciones', ['id_oferta' => $oferta])->assertCreated();
        $upload = fn (int $call, int $requirement, string $filename) => $this->post('/api/postulaciones/convocatorias/'.$call.'/documentos', [
            'id_convocatoria_requisito' => $requirement,
            'archivo' => UploadedFile::fake()->create($filename, 20, 'application/pdf'),
        ]);
        $idDocumento = $upload($convocatoria, $requisito, 'meritos.pdf')->assertCreated()->json('data.id_documento');
        $this->get('/api/postulaciones/documentos/'.$idDocumento.'/archivo')->assertOk();
        Auth::forgetGuards();
        $this->actingAs($otro, 'web')->getJson('/api/postulaciones/documentos/'.$idDocumento.'/archivo')->assertNotFound();
        Auth::forgetGuards();
        $this->actingAs($usuario, 'web');
        $archivoAnterior = DB::table('Documento_Postulacion')->where('id_documento', $idDocumento)->value('archivo');
        $upload($convocatoria, $requisito, 'meritos-reemplazo.pdf')->assertCreated()->assertJsonPath('data.id_documento', $idDocumento);
        Storage::disk('local')->assertMissing($archivoAnterior);
        $otraConvocatoria = $this->crearConvocatoria();
        $otroRequisito = DB::table('Convocatoria_Requisito')->insertGetId([
            'id_convocatoria' => $otraConvocatoria, 'nombre' => 'Formulario oficial de meritos',
            'tipo_aplicacion' => 'General', 'tipo_acreditacion' => 'Documental',
        ], 'id_convocatoria_requisito');
        $otraOferta = $this->crearOferta($otraConvocatoria, 'Otra oferta');
        $this->postJson('/api/postulaciones', ['id_oferta' => $otraOferta])->assertCreated();
        $upload($otraConvocatoria, $otroRequisito, 'meritos-otra-convocatoria.pdf')->assertCreated();
        $this->assertSame(2, DB::table('Documento_Postulacion')->where('id_postulante', $usuario->id_persona)->count());
    }
    public function test_cu4_revisa_requisitos_individuales_y_habilita_solo_al_cumplir_todos(): void
    {
        $revisor = $this->crearUsuarioPostulante('revisor@example.test');
        $this->otorgar($revisor, 'Allow', 'Validar');
        $postulante = $this->crearUsuarioPostulante('solicitante@example.test', $revisor->id_rol);
        $postulacion = $this->crearPostulacion((int) $postulante->id_persona, 'Requisito CU4');
        $idConvocatoria = (int) DB::table('Oferta_auxiliatura')
            ->join('Postulacion', 'Postulacion.id_oferta', '=', 'Oferta_auxiliatura.id_oferta')
            ->where('id_postulacion', $postulacion)->value('id_convocatoria');
        $requisito = DB::table('Convocatoria_Requisito')->insertGetId([
            'id_convocatoria' => $idConvocatoria,
            'nombre' => 'Certificado requerido',
            'tipo_aplicacion' => 'General',
            'tipo_acreditacion' => 'Documental',
        ], 'id_convocatoria_requisito');
        $verificacion = DB::table('Verificacion_Requisito')->insertGetId([
            'id_postulacion' => $postulacion,
            'id_convocatoria_requisito' => $requisito,
        ], 'id_verificacion');

        $this->actingAs($revisor, 'web')
            ->getJson('/api/postulaciones/gestion')
            ->assertOk()->assertJsonPath('data.0.id_postulacion', $postulacion);
        $this->patchJson("/api/postulaciones/gestion/{$postulacion}/requisitos/{$verificacion}", [
            'estado' => 'Cumplido',
        ])->assertStatus(409);
        $this->patchJson("/api/postulaciones/gestion/{$postulacion}/requisitos/{$verificacion}", [
            'estado' => 'Observado', 'observaciones' => 'Adjunte el certificado legible.',
        ])->assertOk();
        $this->assertDatabaseHas('Verificacion_Requisito', [
            'id_verificacion' => $verificacion,
            'estado' => 'Observado',
            'observaciones' => 'Adjunte el certificado legible.',
            'id_usuario_responsable' => $revisor->id_usuario,
        ]);
        $tipoDocumento = $this->crearTipoDocumento('Certificado adjunto');
        $documento = DB::table('Documento_Postulacion')->insertGetId([
            'id_postulante' => $postulante->id_persona,
            'id_convocatoria' => $idConvocatoria,
            'id_tipo_documento' => $tipoDocumento,
            'archivo' => 'expedientes/certificado.pdf',
            'fecha_carga' => now(),
        ], 'id_documento');
        DB::table('Verificacion_documento')->insert([
            'id_verificacion' => $verificacion,
            'id_documento' => $documento,
        ]);
        $this->patchJson("/api/postulaciones/gestion/{$postulacion}/requisitos/{$verificacion}", [
            'estado' => 'Cumplido',
        ])->assertOk();
        $this->assertDatabaseHas('Postulacion', [
            'id_postulacion' => $postulacion,
            'estado_habilitacion' => 'Habilitado',
            'id_usuario_revisor' => $revisor->id_usuario,
        ]);
    }

    public function test_cu4_subsanacion_requiere_observacion_activa_y_pertenencia(): void
    {
        $postulante = $this->crearUsuarioPostulante('subsanar@example.test');
        $this->otorgar($postulante, 'Allow', 'Registrar');
        $otro = $this->crearUsuarioPostulante('ajeno@example.test', $postulante->id_rol);
        $postulacion = $this->crearPostulacion((int) $postulante->id_persona, 'Materia subsanaciÃ³n');
        $convocatoria = (int) DB::table('Oferta_auxiliatura')->join('Postulacion', 'Postulacion.id_oferta', '=', 'Oferta_auxiliatura.id_oferta')
            ->where('id_postulacion', $postulacion)->value('id_convocatoria');
        $requisito = DB::table('Convocatoria_Requisito')->insertGetId([
            'id_convocatoria' => $convocatoria, 'nombre' => 'Certificado',
            'tipo_aplicacion' => 'General', 'tipo_acreditacion' => 'Documental',
        ], 'id_convocatoria_requisito');
        $verificacion = DB::table('Verificacion_Requisito')->insertGetId([
            'id_postulacion' => $postulacion, 'id_convocatoria_requisito' => $requisito,
            'estado' => 'Observado', 'fecha_verificacion' => now(),
        ], 'id_verificacion');
        $tipo = $this->crearTipoDocumento('Certificado');

        $this->actingAs($otro, 'web')->post('/api/postulaciones/mis/'.$postulacion.'/requisitos/'.$verificacion.'/subsanacion', [
            'id_tipo_documento' => $tipo,
            'archivo' => UploadedFile::fake()->create('certificado.pdf', 20, 'application/pdf'),
        ])->assertNotFound();
        Auth::forgetGuards();
        $this->actingAs($postulante, 'web')->post('/api/postulaciones/mis/'.$postulacion.'/requisitos/'.$verificacion.'/subsanacion', [
            'id_tipo_documento' => $tipo,
            'archivo' => UploadedFile::fake()->create('certificado.pdf', 20, 'application/pdf'),
        ])->assertCreated();
        $this->assertDatabaseHas('Verificacion_documento', ['id_verificacion' => $verificacion]);
        DB::table('Verificacion_Requisito')->where('id_verificacion', $verificacion)
            ->update(['fecha_verificacion' => now()->subHours(49)]);
        $this->post('/api/postulaciones/mis/'.$postulacion.'/requisitos/'.$verificacion.'/subsanacion', [
            'id_tipo_documento' => $tipo,
            'archivo' => UploadedFile::fake()->create('certificado-tardio.pdf', 20, 'application/pdf'),
        ])->assertStatus(409);
    }

    private function crearUsuarioPostulante(
        string $correo = 'postulante@example.test',
        ?int $rolExistente = null,
        bool $conPermiso = true,
    ): User {
        $persona = DB::table('Persona')->insertGetId([
            'nombres' => 'Postulante',
            'apellidos' => 'Prueba',
        ], 'id_persona');
        DB::table('Postulante')->insert(['id_persona' => $persona]);

        $rol = $rolExistente ?? DB::table('Rol')->insertGetId([
            'nombre' => 'Postulante',
            'descripcion' => 'Rol Postulante',
        ], 'id_rol');
        $usuario = User::query()->create([
            'id_persona' => $persona,
            'id_rol' => $rol,
            'nombre_usuario' => str_replace(['@', '.'], '-', $correo),
            'correo_acceso' => $correo,
            'password_hash' => Hash::make('ClaveSegura123'),
            'estado' => 'Habilitado',
        ]);

        if ($conPermiso) {
            $this->otorgar($usuario, 'Allow');
        }

        return $usuario;
    }

    private function otorgar(User $usuario, string $efecto, string $accion = 'Listar'): void
    {
        $idFuncionalidad = DB::table('Funcionalidad')->where('nombre', 'Postulaciones')->value('id_funcionalidad');
        $idFuncionalidad ??= DB::table('Funcionalidad')->insertGetId(['nombre' => 'Postulaciones'], 'id_funcionalidad');
        $idAccion = DB::table('Accion')->where('nombre', $accion)->value('id_accion');
        $idAccion ??= DB::table('Accion')->insertGetId(['nombre' => $accion], 'id_accion');
        $idPrivilegio = DB::table('Privilegio')->where([
            'id_funcionalidad' => $idFuncionalidad,
            'id_accion' => $idAccion,
            'efecto' => $efecto,
        ])->value('id_privilegio');
        $idPrivilegio ??= DB::table('Privilegio')->insertGetId([
            'id_funcionalidad' => $idFuncionalidad,
            'id_accion' => $idAccion,
            'efecto' => $efecto,
        ], 'id_privilegio');
        DB::table('Rol_Privilegio')->insertOrIgnore([
            'id_rol' => $usuario->id_rol,
            'id_privilegio' => $idPrivilegio,
        ]);
    }

    private function crearPostulacion(int $idPostulante, string $nombreMateria): int
    {
        $convocatoria = DB::table('Convocatoria')->insertGetId([
            'numero' => 1,
            'gestion' => 2026,
            'estado' => 'Publicada',
        ], 'id_convocatoria');
        $materia = DB::table('Materia')->insertGetId(['nombre' => $nombreMateria], 'id_materia');
        $oferta = DB::table('Oferta_auxiliatura')->insertGetId([
            'id_convocatoria' => $convocatoria,
            'cantidad_plazas' => 1,
        ], 'id_oferta');
        DB::table('Oferta_Catedra')->insert([
            'id_oferta' => $oferta,
            'id_materia' => $materia,
        ]);

        return (int) DB::table('Postulacion')->insertGetId([
            'id_postulante' => $idPostulante,
            'id_oferta' => $oferta,
            'estado_habilitacion' => null,
        ], 'id_postulacion');
    }

    private function crearConvocatoria(array $atributos = []): int
    {
        return (int) DB::table('Convocatoria')->insertGetId(array_merge([
            'numero' => 1,
            'gestion' => 2026,
            'estado' => 'Publicada',
            'max_postulaciones' => 4,
        ], $atributos), 'id_convocatoria');
    }

    private function crearOferta(int $convocatoria, string $materiaNombre): int
    {
        $materia = DB::table('Materia')->insertGetId(['nombre' => $materiaNombre], 'id_materia');
        $oferta = DB::table('Oferta_auxiliatura')->insertGetId([
            'id_convocatoria' => $convocatoria,
            'cantidad_plazas' => 1,
        ], 'id_oferta');
        DB::table('Oferta_Catedra')->insert(['id_oferta' => $oferta, 'id_materia' => $materia]);

        return (int) $oferta;
    }

    private function crearTipoDocumento(string $nombre): int
    {
        return (int) DB::table('Tipo_Documento')->insertGetId(['nombre' => $nombre], 'id_tipo_documento');
    }

    private function crearEsquema(): void
    {
        Schema::create('Rol', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_rol');
            $tabla->string('nombre')->unique();
            $tabla->string('descripcion')->nullable();
        });
        Schema::create('Persona', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_persona');
            $tabla->string('nombres')->nullable();
            $tabla->string('apellidos')->nullable();
        });
        Schema::create('Usuario', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_usuario');
            $tabla->unsignedBigInteger('id_persona')->unique();
            $tabla->unsignedBigInteger('id_rol')->nullable();
            $tabla->string('nombre_usuario')->unique();
            $tabla->string('correo_acceso');
            $tabla->string('password_hash');
            $tabla->string('estado')->nullable();
        });
        Schema::create('Postulante', function (Blueprint $tabla): void {
            $tabla->unsignedBigInteger('id_persona')->primary();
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
            $tabla->primary(['id_rol', 'id_privilegio']);
        });
        Schema::create('Convocatoria', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_convocatoria');
            $tabla->integer('numero')->nullable();
            $tabla->smallInteger('gestion')->nullable();
            $tabla->string('estado')->nullable();
            $tabla->timestamp('fecha_apertura')->nullable();
            $tabla->timestamp('fecha_cierre')->nullable();
            $tabla->timestamp('fecha_inicio_evaluacion')->nullable();
            $tabla->smallInteger('max_postulaciones')->nullable();
        });
        Schema::create('Materia', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_materia');
            $tabla->string('nombre')->nullable();
        });
        Schema::create('Tipo_Laboratorio', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_tipo_laboratorio');
            $tabla->string('nombre')->nullable();
        });
        Schema::create('Oferta_auxiliatura', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_oferta');
            $tabla->unsignedBigInteger('id_convocatoria');
            $tabla->smallInteger('cantidad_plazas')->nullable();
        });
        Schema::create('Oferta_Catedra', function (Blueprint $tabla): void {
            $tabla->unsignedBigInteger('id_oferta')->primary();
            $tabla->unsignedBigInteger('id_materia')->nullable();
        });
        Schema::create('Oferta_Sala_Computo', function (Blueprint $tabla): void {
            $tabla->unsignedBigInteger('id_oferta')->primary();
            $tabla->unsignedBigInteger('id_tipo_laboratorio')->nullable();
        });
        Schema::create('Postulacion', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_postulacion');
            $tabla->unsignedBigInteger('id_postulante');
            $tabla->unsignedBigInteger('id_oferta');
            $tabla->unsignedBigInteger('id_usuario_revisor')->nullable();
            $tabla->string('estado_habilitacion', 20)->nullable();
            $tabla->timestamp('fecha_habilitacion')->nullable();
            $tabla->text('observacion_habilitacion')->nullable();
            $tabla->decimal('puntaje_meritos', 5, 2)->nullable();
            $tabla->decimal('puntaje_examen', 5, 2)->nullable();
            $tabla->decimal('puntaje_final', 5, 2)->nullable();
            $tabla->unique(['id_postulante', 'id_oferta']);
        });
        Schema::create('Convocatoria_Requisito', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_convocatoria_requisito');
            $tabla->unsignedBigInteger('id_convocatoria');
            $tabla->unsignedBigInteger('id_requisito')->nullable();
            $tabla->string('nombre')->nullable();
            $tabla->text('descripcion')->nullable();
            $tabla->string('tipo_aplicacion')->nullable();
            $tabla->string('tipo_acreditacion')->nullable();
        });
        Schema::create('Tipo_Documento', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_tipo_documento');
            $tabla->string('nombre')->unique();
            $tabla->string('descripcion')->nullable();
        });
        Schema::create('Documento_Postulacion', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_documento');
            $tabla->unsignedBigInteger('id_postulante');
            $tabla->unsignedBigInteger('id_convocatoria');
            $tabla->unsignedBigInteger('id_tipo_documento');
            $tabla->string('archivo', 500);
            $tabla->timestamp('fecha_carga')->nullable();
            $tabla->unique(['id_convocatoria', 'id_postulante', 'id_tipo_documento']);
        });
        Schema::create('Verificacion_Requisito', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_verificacion');
            $tabla->unsignedBigInteger('id_postulacion')->nullable();
            $tabla->unsignedBigInteger('id_convocatoria_requisito')->nullable();
            $tabla->string('estado')->nullable();
            $tabla->timestamp('fecha_verificacion')->nullable();
            $tabla->unsignedBigInteger('id_usuario_responsable')->nullable();
            $tabla->text('observaciones')->nullable();
        });
        Schema::create('Verificacion_documento', function (Blueprint $tabla): void {
            $tabla->unsignedBigInteger('id_verificacion');
            $tabla->unsignedBigInteger('id_documento');
            $tabla->primary(['id_verificacion', 'id_documento']);
        });
    }
}

