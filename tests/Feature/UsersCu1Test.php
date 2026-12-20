<?php

namespace Tests\Feature;

use App\Models\Persona;
use App\Models\Rol;
use App\Models\User;
use App\Services\AutorizacionRolPrivilegio;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UsersCu1Test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createSchema();
    }

    protected function tearDown(): void
    {
        foreach ([
            'Rol_Privilegio',
            'Privilegio',
            'Usuario',
            'Postulante',
            'Docente',
            'Accion',
            'Funcionalidad',
            'Rol',
            'Persona',
            'Convocatoria',
            'Carrera',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_applicant_can_request_an_account_with_a_server_assigned_role_and_pending_state(): void
    {
        $applicantRole = Rol::query()->create([
            'nombre' => 'Postulante',
            'descripcion' => 'Rol de postulante.',
        ]);
        $administratorRole = Rol::query()->create([
            'nombre' => 'Administrador',
            'descripcion' => 'Rol de prueba.',
        ]);

        $response = $this->postJson('/api/register', $this->registrationData() + [
            'id_rol' => $administratorRole->id_rol,
            'estado' => 'Habilitado',
        ]);

        $response->assertCreated();
        $user = User::query()->with(['persona', 'rol'])->firstOrFail();

        $this->assertSame($applicantRole->id_rol, $user->id_rol);
        $this->assertSame('Pendiente', $user->estado);
        $this->assertSame('Postulante', $user->rol->nombre);
        $this->assertDatabaseHas('Postulante', ['id_persona' => $user->id_persona]);
        $this->assertTrue(Hash::check('ClaveSegura123', $user->password_hash));
        $this->assertNotSame('ClaveSegura123', $user->password_hash);
    }

    public function test_registration_validates_fields_and_prevents_duplicate_person_documents(): void
    {
        Rol::query()->create(['nombre' => 'Postulante', 'descripcion' => 'Rol de postulante.']);

        $this->postJson('/api/register', $this->registrationData([
            'correo' => 'correo-invalido',
            'password_confirmation' => 'otra-clave',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['correo', 'password']);

        $this->postJson('/api/register', $this->registrationData())->assertCreated();

        $this->postJson('/api/register', $this->registrationData([
            'nombre_usuario' => 'otra_cuenta',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['numero_documento']);

        $this->postJson('/api/register', $this->registrationData([
            'numero_documento' => '111222333',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre_usuario']);

        $this->assertDatabaseCount('Usuario', 1);
        $this->assertDatabaseCount('Persona', 1);
    }

    public function test_password_recovery_hides_unknown_accounts_and_consumes_reset_token_once(): void
    {
        config(['cache.default' => 'array']);
        Notification::fake();
        $usuario = $this->crearUsuarioAdministradorDePrueba();
        $desconocido = $this->postJson('/api/forgot-password', ['correo_acceso' => 'ausente@example.test']);
        $conocido = $this->postJson('/api/forgot-password', ['correo_acceso' => $usuario->correo_acceso]);
        $desconocido->assertOk();
        $conocido->assertOk()->assertExactJson($desconocido->json());
        $token = null;
        Notification::assertSentTo($usuario, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        $datos = [
            'correo_acceso' => $usuario->correo_acceso,
            'token' => $token,
            'password' => 'NuevaClaveSegura123',
            'password_confirmation' => 'NuevaClaveSegura123',
        ];
        $this->postJson('/api/reset-password', $datos)->assertOk();
        $this->assertTrue(Hash::check('NuevaClaveSegura123', $usuario->fresh()->password_hash));
        $this->postJson('/api/reset-password', $datos)->assertUnprocessable();
    }

    public function test_password_reset_token_expires_after_configured_interval(): void
    {
        config(['cache.default' => 'array']);
        $usuario = $this->crearUsuarioAdministradorDePrueba();
        $token = Password::broker('users')->createToken($usuario);
        Carbon::setTestNow(now()->addMinutes((int) config('auth.passwords.users.expire') + 1));

        try {
            $this->postJson('/api/reset-password', [
                'correo_acceso' => $usuario->correo_acceso,
                'token' => $token,
                'password' => 'NuevaClaveSegura123',
                'password_confirmation' => 'NuevaClaveSegura123',
            ])->assertUnprocessable();
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_roles_privileges_matrix_is_authorized_and_prevents_escalation(): void
    {
        $actor = $this->crearUsuarioAdministradorDePrueba();
        $destino = Rol::query()->create(['nombre' => 'Operador', 'descripcion' => 'Rol administrado.']);
        $this->otorgarPrivilegio($actor, 'Listar', 'Allow', 'Roles');
        $this->otorgarPrivilegio($actor, 'Editar', 'Allow', 'Roles');
        $this->otorgarPrivilegio($actor, 'Listar', 'Allow', 'Usuarios');
        $grantable = DB::table('Privilegio as p')->join('Funcionalidad as f', 'f.id_funcionalidad', '=', 'p.id_funcionalidad')
            ->join('Accion as a', 'a.id_accion', '=', 'p.id_accion')->where('f.nombre', 'Usuarios')->where('a.nombre', 'Listar')->where('p.efecto', 'Allow')->value('p.id_privilegio');
        $noDelegable = DB::table('Privilegio')->insertGetId([
            'id_funcionalidad' => DB::table('Funcionalidad')->insertGetId(['nombre' => 'Resultados', 'descripcion' => 'Resultados']),
            'id_accion' => DB::table('Accion')->insertGetId(['nombre' => 'Publicar', 'descripcion' => 'Publicar']),
            'efecto' => 'Allow',
        ], 'id_privilegio');

        $this->actingAs($actor, 'web')->getJson('/api/roles')->assertOk();
        $this->getJson("/api/roles/{$destino->id_rol}/privilegios")->assertOk()
            ->assertJsonPath('data.privilegios.0.delegable', false);
        $this->putJson("/api/roles/{$destino->id_rol}/privilegios", ['privilegios' => [$grantable]])->assertOk();
        $this->assertTrue(app(AutorizacionRolPrivilegio::class)->permite($actor->fresh()->setAttribute('id_rol', $destino->id_rol), 'Usuarios', 'Listar'));
        $this->putJson("/api/roles/{$destino->id_rol}/privilegios", ['privilegios' => [$noDelegable]])->assertUnprocessable();
        $this->putJson("/api/roles/{$actor->id_rol}/privilegios", ['privilegios' => []])->assertStatus(409);
    }

    public function test_registration_fails_closed_when_the_postulante_role_is_not_configured(): void
    {
        $this->postJson('/api/register', $this->registrationData())->assertServiceUnavailable();

        $this->assertDatabaseCount('Persona', 0);
        $this->assertDatabaseCount('Usuario', 0);
    }

    public function test_pending_applicant_cannot_log_in(): void
    {
        Rol::query()->create(['nombre' => 'Postulante', 'descripcion' => 'Rol de postulante.']);

        $this->postJson('/api/register', $this->registrationData())->assertCreated();

        $this->postJson('/login', [
            'nombre_usuario' => 'postulante_prueba',
            'password' => 'ClaveSegura123',
        ])->assertForbidden();

        $this->assertGuest('web');
    }

    public function test_enabled_account_uses_session_authentication_and_can_log_out(): void
    {
        $role = Rol::query()->create(['nombre' => 'Postulante', 'descripcion' => 'Rol de postulante.']);
        $this->postJson('/api/register', $this->registrationData())->assertCreated();
        $user = User::query()->firstOrFail();
        $user->forceFill(['estado' => 'Habilitado'])->save();

        $this->postJson('/login', [
            'nombre_usuario' => 'postulante_prueba',
            'password' => 'ClaveSegura123',
        ])
            ->assertOk()
            ->assertJsonPath('data.rol', $role->nombre)
            ->assertJsonMissingPath('data.password_hash');

        $this->assertAuthenticatedAs($user->fresh(), 'web');
        $this->getJson('/api/user')->assertOk()->assertJsonPath('data.nombre_usuario', 'postulante_prueba');

        $this->postJson('/logout')->assertOk();
        $this->assertGuest('web');
        Auth::forgetGuards();
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_role_privilege_deny_overrides_allow(): void
    {
        $role = Rol::query()->create(['nombre' => 'Pruebas', 'descripcion' => 'Rol de prueba.']);
        $user = User::query()->create([
            'id_persona' => $this->createPerson(),
            'id_rol' => $role->id_rol,
            'nombre_usuario' => 'autorizacion',
            'correo_acceso' => 'autorizacion@example.test',
            'password_hash' => Hash::make('ClaveSegura123'),
            'estado' => 'Habilitado',
        ]);
        $functionalityId = DB::table('Funcionalidad')->insertGetId([
            'nombre' => 'Usuarios',
            'descripcion' => 'Gestión de usuarios.',
        ], 'id_funcionalidad');
        $actionId = DB::table('Accion')->insertGetId([
            'nombre' => 'Consultar',
            'descripcion' => 'Consulta.',
        ], 'id_accion');
        $allowId = DB::table('Privilegio')->insertGetId([
            'id_funcionalidad' => $functionalityId,
            'id_accion' => $actionId,
            'efecto' => 'Allow',
        ], 'id_privilegio');
        DB::table('Rol_Privilegio')->insert([
            'id_rol' => $role->id_rol,
            'id_privilegio' => $allowId,
        ]);

        $authorization = app(AutorizacionRolPrivilegio::class);
        $this->assertTrue($authorization->permite($user, 'Usuarios', 'Consultar'));

        $denyId = DB::table('Privilegio')->insertGetId([
            'id_funcionalidad' => $functionalityId,
            'id_accion' => $actionId,
            'efecto' => 'Deny',
        ], 'id_privilegio');
        DB::table('Rol_Privilegio')->insert([
            'id_rol' => $role->id_rol,
            'id_privilegio' => $denyId,
        ]);

        $this->assertFalse($authorization->permite($user, 'Usuarios', 'Consultar'));
        $this->assertFalse($authorization->permite($user, 'Usuarios', 'Eliminar'));
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    public function test_postulante_is_denied_from_administrative_user_routes(): void
    {
        Rol::query()->create(['nombre' => 'Postulante', 'descripcion' => 'Rol de postulante.']);
        $this->postJson('/api/register', $this->registrationData())->assertCreated();

        $this->actingAs(User::query()->firstOrFail(), 'web')
            ->getJson('/api/usuarios')
            ->assertForbidden();
    }

    public function test_admin_list_route_requires_allow_and_deny_overrides_allow(): void
    {
        $usuario = $this->crearUsuarioAdministradorDePrueba();
        $this->otorgarPrivilegio($usuario, 'Listar', 'Allow');
        $this->actingAs($usuario, 'web')->getJson('/api/usuarios')->assertOk();

        $this->otorgarPrivilegio($usuario, 'Listar', 'Deny');
        $this->getJson('/api/usuarios')->assertForbidden();
    }

    public function test_authorized_user_can_enable_and_discard_pending_applicants(): void
    {
        Rol::query()->create(['nombre' => 'Postulante', 'descripcion' => 'Rol de postulante.']);
        $this->postJson('/api/register', $this->registrationData())->assertCreated();
        $this->postJson('/api/register', $this->registrationData([
            'numero_documento' => '987654320', 'nombre_usuario' => 'postulante_dos',
        ]))->assertCreated();
        $actor = $this->crearUsuarioAdministradorDePrueba();
        $this->otorgarPrivilegio($actor, 'Validar', 'Allow');
        $this->otorgarPrivilegio($actor, 'Validar', 'Deny');
        $ids = User::query()->orderBy('id_usuario')->pluck('id_usuario');

        $this->actingAs($actor, 'web')->patchJson("/api/usuarios/{$ids[0]}/decision-postulante", ['decision' => 'Habilitado'])
            ->assertForbidden();
        $denegacion = DB::table('Privilegio as p')
            ->join('Accion as a', 'a.id_accion', '=', 'p.id_accion')
            ->where('a.nombre', 'Validar')->where('p.efecto', 'Deny')
            ->value('p.id_privilegio');
        DB::table('Rol_Privilegio')->where('id_rol', $actor->id_rol)->where('id_privilegio', $denegacion)->delete();

        $this->actingAs($actor, 'web')->patchJson("/api/usuarios/{$ids[0]}/decision-postulante", ['decision' => 'Habilitado'])
            ->assertOk()->assertJsonPath('data.estado', 'Habilitado');
        $this->patchJson("/api/usuarios/{$ids[1]}/decision-postulante", ['decision' => 'Descartado'])
            ->assertOk()->assertJsonPath('data.estado', 'Descartado');
        $this->patchJson("/api/usuarios/{$ids[1]}/decision-postulante", ['decision' => 'Habilitado'])
            ->assertConflict();
        $this->patchJson("/api/usuarios/{$ids[1]}/decision-postulante", ['decision' => 'Otro'])
            ->assertUnprocessable();
        $this->patchJson("/api/usuarios/{$actor->id_usuario}/decision-postulante", ['decision' => 'Habilitado'])
            ->assertNotFound();
    }

    public function test_institutional_account_requires_privilege_existing_docente_and_existing_role(): void
    {
        $actor = $this->crearUsuarioAdministradorDePrueba();
        $personaId = $this->crearDocenteDePrueba();
        $payload = [
            'id_persona' => $personaId, 'id_rol' => $actor->id_rol,
            'nombre_usuario' => 'docente_prueba', 'correo_acceso' => 'docente@example.test',
            'password' => 'ClaveSegura123',
        ];

        $this->actingAs($actor, 'web')->postJson('/api/usuarios/institucionales', $payload)->assertForbidden();
        $this->otorgarPrivilegio($actor, 'Registrar', 'Allow');
        $personaSinDocencia = $this->createPerson();
        $this->postJson('/api/usuarios/institucionales', array_merge($payload, [
            'id_persona' => $personaSinDocencia, 'nombre_usuario' => 'persona_sin_docencia',
        ]))->assertUnprocessable();
        $this->postJson('/api/usuarios/institucionales', array_merge($payload, [
            'id_persona' => $actor->id_persona, 'nombre_usuario' => 'autorregistro',
        ]))->assertUnprocessable();
        $this->postJson('/api/usuarios/institucionales', $payload)->assertCreated();
        $this->assertDatabaseHas('Usuario', ['id_persona' => $personaId, 'estado' => 'Habilitado']);
        $this->postJson('/api/usuarios/institucionales', array_merge($payload, [
            'nombre_usuario' => 'docente_inexistente', 'id_persona' => 99999,
        ]))->assertUnprocessable();
    }

    public function test_docente_crud_reuses_persona_and_docente_entities_and_checks_privileges(): void
    {
        $actor = $this->crearUsuarioAdministradorDePrueba();
        $payload = [
            'numero_documento' => 'DOC-2026-001',
            'nombres' => 'María Elena',
            'apellidos' => 'Rojas Paz',
            'correo' => 'maria.rojas@example.test',
            'telefono' => '70012345',
        ];

        $this->actingAs($actor, 'web')->getJson('/api/usuarios/docentes')->assertForbidden();
        $this->postJson('/api/usuarios/docentes', $payload)->assertForbidden();

        $this->otorgarPrivilegio($actor, 'Registrar', 'Allow');
        $created = $this->postJson('/api/usuarios/docentes', $payload)
            ->assertCreated()
            ->assertJsonPath('data.nombres', 'María Elena')
            ->assertJsonPath('data.tiene_cuenta', false);
        $this->postJson('/api/usuarios/docentes', $payload)
            ->assertUnprocessable()->assertJsonValidationErrors(['numero_documento']);
        $persona = $created->json('data.id_persona');
        $this->assertDatabaseHas('Persona', ['id_persona' => $persona, 'numero_documento' => 'DOC-2026-001']);
        $this->assertDatabaseHas('Docente', ['id_persona' => $persona]);
        $this->getJson('/api/usuarios/docentes')->assertOk()->assertJsonPath('data.0.id_persona', $persona);
        $this->getJson('/api/usuarios/personas-docentes-disponibles')
            ->assertOk()->assertJsonPath('data.0.id_persona', $persona);
        $this->getJson("/api/usuarios/docentes/{$persona}")->assertForbidden();
        $this->putJson("/api/usuarios/docentes/{$persona}", $payload)->assertForbidden();

        $this->otorgarPrivilegio($actor, 'Editar', 'Allow');
        $this->getJson("/api/usuarios/docentes/{$persona}")->assertOk()->assertJsonPath('data.correo', $payload['correo']);
        $this->putJson("/api/usuarios/docentes/{$persona}", array_merge($payload, [
            'nombres' => 'María Elena Inés',
            'telefono' => '70054321',
        ]))->assertOk()->assertJsonPath('data.nombres', 'María Elena Inés');
        $this->assertDatabaseHas('Persona', ['id_persona' => $persona, 'telefono' => '70054321']);
        $this->assertDatabaseCount('Docente', 1);
        $this->postJson('/api/usuarios/institucionales', [
            'id_persona' => $persona,
            'id_rol' => $actor->id_rol,
            'nombre_usuario' => 'docente_maria',
            'correo_acceso' => 'maria.acceso@example.test',
            'password' => 'ClaveSegura123',
        ])->assertCreated();
        $this->getJson('/api/usuarios/docentes')->assertJsonPath('data.0.tiene_cuenta', true);
    }

    public function test_convocatoria_registration_and_consultation_require_explicit_privileges(): void
    {
        $actor = $this->crearUsuarioAdministradorDePrueba();
        $datos = ['numero' => 1, 'gestion' => 2026, 'fecha_apertura' => '2026-12-01 08:00:00'];

        $this->actingAs($actor, 'web')->postJson('/api/convocatorias', $datos)->assertForbidden();
        $this->otorgarPrivilegio($actor, 'Registrar', 'Allow', 'Convocatorias');
        $creada = $this->postJson('/api/convocatorias', $datos)
            ->assertCreated()->assertJsonPath('data.max_postulaciones', 4);
        $id = $creada->json('data.id_convocatoria');

        $this->otorgarPrivilegio($actor, 'Listar', 'Allow', 'Convocatorias');
        $this->getJson('/api/convocatorias')->assertOk()->assertJsonPath('data.0.numero', 1);
        $this->getJson("/api/convocatorias/{$id}")->assertForbidden();
        $this->otorgarPrivilegio($actor, 'Consultar', 'Allow', 'Convocatorias');
        $this->getJson("/api/convocatorias/{$id}")->assertOk()->assertJsonPath('numero', 1);
    }

    public function test_convocatoria_validation_rejects_invalid_number_and_year(): void
    {
        $actor = $this->crearUsuarioAdministradorDePrueba();
        $this->otorgarPrivilegio($actor, 'Registrar', 'Allow', 'Convocatorias');

        $this->actingAs($actor, 'web')->postJson('/api/convocatorias', [
            'numero' => 0, 'gestion' => 2026,
        ])->assertUnprocessable()->assertJsonValidationErrors(['numero']);
    }

    public function test_carrera_catalog_supports_authorized_registration_listing_and_editing(): void
    {
        $actor = $this->crearUsuarioAdministradorDePrueba();
        $datos = ['nombre' => 'Ingeniería de Sistemas'];

        $this->actingAs($actor, 'web')->postJson('/api/carreras', $datos)->assertForbidden();
        $this->otorgarPrivilegio($actor, 'Registrar', 'Allow', 'Carreras');
        $creada = $this->postJson('/api/carreras', $datos)->assertCreated()->assertJsonPath('data.nombre', $datos['nombre']);
        $id = $creada->json('data.id_carrera');
        $this->postJson('/api/carreras', $datos)->assertUnprocessable()->assertJsonValidationErrors(['nombre']);

        $this->otorgarPrivilegio($actor, 'Listar', 'Allow', 'Carreras');
        $this->getJson('/api/carreras')->assertOk()->assertJsonPath('data.0.nombre', $datos['nombre']);
        $this->putJson("/api/carreras/{$id}", ['nombre' => 'Ingeniería Informática'])->assertForbidden();
        $this->otorgarPrivilegio($actor, 'Editar', 'Allow', 'Carreras');
        $this->putJson("/api/carreras/{$id}", ['nombre' => 'Ingeniería Informática'])
            ->assertOk()->assertJsonPath('data.nombre', 'Ingeniería Informática');
    }

    public function test_local_access_command_refuses_nonlocal_environment(): void
    {
        $this->artisan('local:preparar-acceso-pruebas', ['--correo-acceso' => 'revisor@example.test'])
            ->assertExitCode(1);

        $this->assertDatabaseCount('Rol', 0);
    }

    public function test_local_access_command_bootstraps_first_user_from_empty_tables(): void
    {
        config(['app.env' => 'local']);
        $this->app->instance('env', 'local');

        $this->artisan('local:preparar-acceso-pruebas', [
            '--correo-acceso' => 'desarrollo@example.test',
        ])
            ->expectsQuestion('Nombre de usuario', 'desarrollo_local')
            ->expectsChoice('¿Cómo desea asociar la Persona?', 'Crear una Persona nueva', [
                'Crear una Persona nueva', 'Seleccionar una Persona existente',
            ])
            ->expectsQuestion('Número de documento', '123456789')
            ->expectsQuestion('Nombres', 'Usuario Desarrollo')
            ->expectsQuestion('Apellidos', 'Pruebas Locales')
            ->expectsQuestion('Correo personal', 'persona@example.test')
            ->expectsQuestion('Teléfono', '70000001')
            ->expectsQuestion('Contraseña (entrada oculta)', 'ClaveLocal123')
            ->expectsQuestion('Repita la contraseña', 'ClaveLocal123')
            ->expectsConfirmation('¿Aplicar estos cambios a la cuenta y al rol local exclusivo?', 'yes')
            ->assertSuccessful();

        $usuario = User::query()->with('rol')->firstOrFail();
        $this->assertSame('Habilitado', $usuario->estado);
        $this->assertSame('desarrollo_local', $usuario->nombre_usuario);
        $this->assertSame('Pruebas visuales local inicial', $usuario->rol->nombre);
        $this->assertTrue(Hash::check('ClaveLocal123', $usuario->password_hash));
        $this->assertNotSame('ClaveLocal123', $usuario->password_hash);
        $this->assertDatabaseCount('Persona', 1);
        $this->assertDatabaseCount('Rol_Privilegio', 51);
        $this->assertDatabaseHas('Funcionalidad', ['nombre' => 'Usuarios']);
        $this->assertDatabaseHas('Accion', ['nombre' => 'Validar']);
        $this->assertDatabaseHas('Accion', ['nombre' => 'Publicar']);
        $idFuncionalidad = DB::table('Funcionalidad')->where('nombre', 'Convocatorias')->value('id_funcionalidad');
        $idAccion = DB::table('Accion')->where('nombre', 'Publicar')->value('id_accion');
        $idPrivilegio = DB::table('Privilegio')
            ->where('id_funcionalidad', $idFuncionalidad)
            ->where('id_accion', $idAccion)
            ->where('efecto', 'Allow')
            ->value('id_privilegio');
        $this->assertDatabaseHas('Rol_Privilegio', [
            'id_rol' => $usuario->id_rol,
            'id_privilegio' => $idPrivilegio,
        ]);
    }

    public function test_local_access_command_reuses_existing_person_and_is_idempotent(): void
    {
        config(['app.env' => 'local']);
        $this->app->instance('env', 'local');
        $personaId = $this->createPerson();

        $this->artisan('local:preparar-acceso-pruebas', [
            '--correo-acceso' => 'seleccionado@example.test',
            '--id-persona' => $personaId,
        ])
            ->expectsQuestion('Nombre de usuario', 'seleccionado_local')
            ->expectsQuestion('Contraseña (entrada oculta)', 'ClaveLocal123')
            ->expectsQuestion('Repita la contraseña', 'ClaveLocal123')
            ->expectsConfirmation('¿Aplicar estos cambios a la cuenta y al rol local exclusivo?', 'yes')
            ->assertSuccessful();

        $this->assertDatabaseCount('Persona', 1);
        $this->assertDatabaseCount('Usuario', 1);
        $this->assertSame($personaId, User::query()->firstOrFail()->id_persona);

        $this->artisan('local:preparar-acceso-pruebas', [
            '--correo-acceso' => 'seleccionado@example.test',
        ])->assertSuccessful();

        $this->assertDatabaseCount('Usuario', 1);
        $this->assertDatabaseCount('Rol', 1);
        $this->assertDatabaseCount('Rol_Privilegio', 51);
    }

    public function test_local_access_command_can_choose_an_existing_person_interactively(): void
    {
        config(['app.env' => 'local']);
        $this->app->instance('env', 'local');
        $personaId = $this->createPerson();
        $persona = Persona::query()->findOrFail($personaId);
        $opcionesPersona = ["{$personaId} — {$persona->numero_documento} — {$persona->nombres} {$persona->apellidos}"];

        $this->artisan('local:preparar-acceso-pruebas', [
            '--correo-acceso' => 'seleccion@example.test',
        ])
            ->expectsQuestion('Nombre de usuario', 'seleccion_local')
            ->expectsChoice('¿Cómo desea asociar la Persona?', 'Seleccionar una Persona existente', [
                'Crear una Persona nueva', 'Seleccionar una Persona existente',
            ])
            ->expectsChoice('Seleccione la Persona (ID — documento — nombre)', $opcionesPersona[0], $opcionesPersona)
            ->expectsQuestion('Contraseña (entrada oculta)', 'ClaveLocal123')
            ->expectsQuestion('Repita la contraseña', 'ClaveLocal123')
            ->expectsConfirmation('¿Aplicar estos cambios a la cuenta y al rol local exclusivo?', 'yes')
            ->assertSuccessful();

        $this->assertDatabaseCount('Persona', 1);
        $this->assertDatabaseHas('Usuario', ['id_persona' => $personaId, 'estado' => 'Habilitado']);
    }

    public function test_cors_allows_explicit_local_origin_with_credentials_and_rejects_other_origins(): void
    {
        $permitida = $this->withHeaders([
            'Origin' => 'http://127.0.0.1:5173',
            'Access-Control-Request-Method' => 'GET',
            'Access-Control-Request-Headers' => 'X-XSRF-TOKEN,Content-Type',
        ])->options('/api/carreras');

        $permitida->assertNoContent();
        $this->assertSame(
            'http://127.0.0.1:5173',
            $permitida->headers->get('Access-Control-Allow-Origin'),
        );
        $this->assertSame('true', $permitida->headers->get('Access-Control-Allow-Credentials'));

        $noPermitida = $this->withHeaders([
            'Origin' => 'https://origen-ajeno.example',
            'Access-Control-Request-Method' => 'GET',
        ])->options('/api/carreras');

        $noPermitida->assertNoContent();
        $this->assertNull($noPermitida->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_sanctum_csrf_endpoint_sets_the_xsrf_cookie(): void
    {
        $this->get('/sanctum/csrf-cookie')
            ->assertNoContent()
            ->assertCookie('XSRF-TOKEN');
    }

    public function test_local_access_command_requires_confirmation_and_only_changes_target_user(): void
    {
        config(['app.env' => 'local']);
        $this->app->instance('env', 'local');

        $objetivo = $this->crearUsuarioAdministradorDePrueba();
        $otroRol = Rol::query()->create(['nombre' => 'Otro perfil', 'descripcion' => 'Perfil ajeno.']);
        $otraPersona = $this->createPerson();
        $otroUsuario = User::query()->create([
            'id_persona' => $otraPersona,
            'id_rol' => $otroRol->id_rol,
            'nombre_usuario' => 'otro_usuario',
            'correo_acceso' => 'otro@example.test',
            'password_hash' => Hash::make('ClaveSegura123'),
            'estado' => 'Habilitado',
        ]);
        foreach (['Usuarios', 'Convocatorias', 'Carreras'] as $funcionalidad) {
            DB::table('Funcionalidad')->insert(['nombre' => $funcionalidad, 'descripcion' => $funcionalidad]);
        }
        foreach (['Listar', 'Consultar', 'Registrar', 'Validar', 'Editar'] as $accion) {
            DB::table('Accion')->insert(['nombre' => $accion, 'descripcion' => $accion]);
        }
        $this->otorgarPrivilegio($objetivo, 'Listar', 'Allow');
        $privilegiosRolAnterior = DB::table('Rol_Privilegio')
            ->where('id_rol', $objetivo->id_rol)
            ->count();

        $this->artisan('local:preparar-acceso-pruebas', ['--correo-acceso' => $objetivo->correo_acceso])
            ->expectsConfirmation('¿Aplicar estos cambios a la cuenta y al rol local exclusivo?', 'yes')
            ->assertSuccessful();

        $objetivoActualizado = $objetivo->fresh();
        $this->assertNotSame($objetivo->id_rol, $objetivoActualizado->id_rol);
        $this->assertSame($otroRol->id_rol, $otroUsuario->fresh()->id_rol);
        $this->assertSame($privilegiosRolAnterior, DB::table('Rol_Privilegio')
            ->where('id_rol', $objetivo->id_rol)
            ->count());
        $this->assertSame('Habilitado', $objetivoActualizado->estado);
        $this->assertTrue(Hash::check('ClaveSegura123', $objetivoActualizado->password_hash));

        $this->assertDatabaseCount('Rol_Privilegio', $privilegiosRolAnterior + 51);
        $this->assertDatabaseHas('Rol', [
            'id_rol' => $objetivoActualizado->id_rol,
            'nombre' => "Pruebas visuales local {$objetivo->id_usuario}",
        ]);
    }

    public function test_local_access_command_preserves_deny_precedence(): void
    {
        config(['app.env' => 'local']);
        $this->app->instance('env', 'local');
        $objetivo = $this->crearUsuarioAdministradorDePrueba();

        $this->artisan('local:preparar-acceso-pruebas', ['--correo-acceso' => $objetivo->correo_acceso])
            ->expectsConfirmation('¿Aplicar estos cambios a la cuenta y al rol local exclusivo?', 'yes')
            ->assertSuccessful();

        $rolPruebas = $objetivo->fresh()->id_rol;
        $funcionalidad = DB::table('Funcionalidad')->where('nombre', 'Carreras')->value('id_funcionalidad');
        $accion = DB::table('Accion')->where('nombre', 'Listar')->value('id_accion');
        $denegacion = DB::table('Privilegio')->insertGetId([
            'id_funcionalidad' => $funcionalidad,
            'id_accion' => $accion,
            'efecto' => 'Deny',
        ], 'id_privilegio');
        DB::table('Rol_Privilegio')->insert(['id_rol' => $rolPruebas, 'id_privilegio' => $denegacion]);

        $this->artisan('local:preparar-acceso-pruebas', ['--correo-acceso' => $objetivo->correo_acceso])
            ->assertExitCode(1);

        $this->assertDatabaseHas('Rol_Privilegio', [
            'id_rol' => $rolPruebas,
            'id_privilegio' => $denegacion,
        ]);
    }

    private function crearDocenteDePrueba(): int
    {
        $id = $this->createPerson();
        DB::table('Docente')->insert(['id_persona' => $id]);

        return $id;
    }

    private function crearUsuarioAdministradorDePrueba(): User
    {
        $rol = Rol::query()->create(['nombre' => 'Revisor', 'descripcion' => 'Rol de prueba.']);

        return User::query()->create([
            'id_persona' => $this->createPerson(), 'id_rol' => $rol->id_rol,
            'nombre_usuario' => 'revisor_prueba', 'correo_acceso' => 'revisor@example.test',
            'password_hash' => Hash::make('ClaveSegura123'), 'estado' => 'Habilitado',
        ]);
    }

    private function otorgarPrivilegio(
        User $usuario,
        string $accion,
        string $efecto,
        string $funcionalidad = 'Usuarios',
    ): void {
        $funcionalidadId = DB::table('Funcionalidad')->where('nombre', $funcionalidad)->value('id_funcionalidad');
        $funcionalidadId ??= DB::table('Funcionalidad')->insertGetId([
            'nombre' => $funcionalidad, 'descripcion' => $funcionalidad,
        ], 'id_funcionalidad');
        $accionId = DB::table('Accion')->where('nombre', $accion)->value('id_accion');
        $accionId ??= DB::table('Accion')->insertGetId([
            'nombre' => $accion, 'descripcion' => $accion,
        ], 'id_accion');
        $privilegioId = DB::table('Privilegio')->insertGetId([
            'id_funcionalidad' => $funcionalidadId, 'id_accion' => $accionId, 'efecto' => $efecto,
        ], 'id_privilegio');
        DB::table('Rol_Privilegio')->insert([
            'id_rol' => $usuario->id_rol, 'id_privilegio' => $privilegioId,
        ]);
    }

    private function registrationData(array $overrides = []): array
    {
        return array_merge([
            'numero_documento' => '987654321',
            'nombres' => 'Ana María',
            'apellidos' => 'Prueba FICCT',
            'correo' => 'ana@example.test',
            'telefono' => '70000000',
            'nombre_usuario' => 'postulante_prueba',
            'password' => 'ClaveSegura123',
            'password_confirmation' => 'ClaveSegura123',
        ], $overrides);
    }

    private function createPerson(): int
    {
        return (int) DB::table('Persona')->insertGetId([
            'numero_documento' => '123456789',
            'nombres' => 'Usuario',
            'apellidos' => 'Prueba',
            'correo' => 'usuario@example.test',
            'telefono' => '70000001',
        ], 'id_persona');
    }

    private function createSchema(): void
    {
        Schema::create('Persona', function (Blueprint $table): void {
            $table->bigIncrements('id_persona');
            $table->string('numero_documento', 30);
            $table->string('nombres', 120);
            $table->string('apellidos', 120);
            $table->string('correo', 180);
            $table->string('telefono', 30);
        });

        Schema::create('Convocatoria', function (Blueprint $table): void {
            $table->bigIncrements('id_convocatoria');
            $table->integer('numero')->nullable();
            $table->smallInteger('gestion')->nullable();
            $table->string('estado', 30)->nullable();
            $table->timestamp('fecha_apertura')->nullable();
            $table->timestamp('fecha_cierre')->nullable();
            $table->timestamp('fecha_inicio_evaluacion')->nullable();
            $table->timestamp('fecha_publicacion_resultados')->nullable();
            $table->timestamp('fecha_finalizacion')->nullable();
            $table->smallInteger('max_postulaciones')->nullable();
        });

        Schema::create('Carrera', function (Blueprint $table): void {
            $table->bigIncrements('id_carrera');
            $table->string('codigo', 30)->nullable()->unique();
            $table->string('nombre', 120)->nullable()->unique();
        });

        Schema::create('Postulante', function (Blueprint $table): void {
            $table->unsignedBigInteger('id_persona')->primary();
            $table->foreign('id_persona')->references('id_persona')->on('Persona');
        });

        Schema::create('Docente', function (Blueprint $table): void {
            $table->unsignedBigInteger('id_persona')->primary();
            $table->foreign('id_persona')->references('id_persona')->on('Persona');
        });

        Schema::create('Rol', function (Blueprint $table): void {
            $table->bigIncrements('id_rol');
            $table->string('nombre', 80)->unique();
            $table->string('descripcion', 255);
        });

        Schema::create('Usuario', function (Blueprint $table): void {
            $table->bigIncrements('id_usuario');
            $table->unsignedBigInteger('id_persona')->unique();
            $table->unsignedBigInteger('id_rol');
            $table->string('nombre_usuario', 80)->unique();
            $table->string('correo_acceso', 180);
            $table->string('password_hash', 255);
            $table->string('estado', 20);
            $table->foreign('id_persona')->references('id_persona')->on('Persona');
            $table->foreign('id_rol')->references('id_rol')->on('Rol');
        });

        Schema::create('Funcionalidad', function (Blueprint $table): void {
            $table->bigIncrements('id_funcionalidad');
            $table->string('nombre', 100)->unique();
            $table->string('descripcion', 255);
        });

        Schema::create('Accion', function (Blueprint $table): void {
            $table->bigIncrements('id_accion');
            $table->string('nombre', 80)->unique();
            $table->string('descripcion', 255);
        });

        Schema::create('Privilegio', function (Blueprint $table): void {
            $table->bigIncrements('id_privilegio');
            $table->unsignedBigInteger('id_funcionalidad');
            $table->unsignedBigInteger('id_accion');
            $table->string('efecto', 10);
            $table->foreign('id_funcionalidad')->references('id_funcionalidad')->on('Funcionalidad');
            $table->foreign('id_accion')->references('id_accion')->on('Accion');
        });

        Schema::create('Rol_Privilegio', function (Blueprint $table): void {
            $table->unsignedBigInteger('id_rol');
            $table->unsignedBigInteger('id_privilegio');
            $table->primary(['id_rol', 'id_privilegio']);
            $table->foreign('id_rol')->references('id_rol')->on('Rol');
            $table->foreign('id_privilegio')->references('id_privilegio')->on('Privilegio');
        });
    }
}
