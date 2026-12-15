<?php

namespace App\Console\Commands;

use App\Models\Persona;
use App\Models\User;
use Database\Seeders\TipoDocumentoCu3Seeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\Console\Command\Command as CommandResult;

class PrepararAccesoPruebasLocal extends Command
{
    protected $signature = 'local:preparar-acceso-pruebas
        {--correo-acceso= : Correo de acceso de la cuenta que se creará o seleccionará}
        {--id-persona= : Identificador de una Persona existente}';

    protected $description = 'Prepara una cuenta exclusiva para pruebas administrativas locales';

    /** @var array<string, array<string, string>> */
    private array $privilegiosRequeridos = [
        'Usuarios' => [
            'Listar' => 'Listar cuentas de usuario.',
            'Consultar' => 'Consultar cuentas de usuario.',
            'Registrar' => 'Registrar cuentas institucionales.',
            'Editar' => 'Actualizar datos personales de docentes.',
            'Validar' => 'Resolver solicitudes de cuenta de postulante.',
        ],
        'Convocatorias' => [
            'Listar' => 'Listar convocatorias.',
            'Consultar' => 'Consultar convocatorias.',
            'Registrar' => 'Registrar convocatorias.',
            'Editar' => 'Editar convocatorias y áreas de conocimiento.',
            'Publicar' => 'Publicar y abrir convocatorias.',
        ],
        'Carreras' => [
            'Listar' => 'Listar carreras.',
            'Registrar' => 'Registrar carreras.',
            'Editar' => 'Editar carreras.',
        ],
        'Roles' => [
            'Listar' => 'Consultar roles y su matriz de privilegios.',
            'Editar' => 'Administrar privilegios de roles sin autoescalamiento.',
        ],
        'Materias' => ['Listar' => 'Consultar materias.', 'Registrar' => 'Registrar materias.', 'Editar' => 'Editar materias sin referencias.'],
        'Aulas' => ['Listar' => 'Consultar aulas.', 'Registrar' => 'Registrar aulas.', 'Editar' => 'Editar aulas sin turnos asociados.'],
        'TiposLaboratorio' => ['Listar' => 'Consultar tipos de laboratorio.', 'Registrar' => 'Registrar tipos de laboratorio.', 'Editar' => 'Editar tipos sin ofertas asociadas.'],
        'TiposDocumentales' => ['Listar' => 'Consultar tipos documentales.', 'Registrar' => 'Registrar tipos documentales.', 'Editar' => 'Editar tipos no utilizados.'],
        'Requisitos' => ['Listar' => 'Consultar el catálogo de requisitos.', 'Registrar' => 'Registrar requisitos.', 'Editar' => 'Editar requisitos no utilizados.'],
        'AreasConocimiento' => ['Listar' => 'Consultar áreas de conocimiento.', 'Registrar' => 'Registrar áreas.', 'Editar' => 'Editar áreas.'],
        'Postulaciones' => [
            'Listar' => 'Consultar postulaciones y expedientes.',
            'Registrar' => 'Registrar postulaciones y cargar documentos.',
            'Validar' => 'Revisar requisitos y resolver habilitación.',
        ],
        'Meritos' => [
            'Listar' => 'Consultar formularios y puntuaciones de méritos.',
            'Registrar' => 'Registrar puntuaciones de méritos.',
        ],
        'Evaluaciones' => [
            'Listar' => 'Consultar asignaciones y evaluaciones.',
            'Asignar' => 'Asignar docentes evaluadores.',
            'Registrar' => 'Registrar calificaciones de examen.',
            'Modificar' => 'Modificar una calificación con justificación.',
            'Reprogramar' => 'Reprogramar evaluaciones con motivo registrado.',
        ],
        'Resultados' => [
            'Listar' => 'Consultar resultados y rankings.',
            'Calcular' => 'Calcular resultados finales.',
            'Publicar' => 'Publicar resultados de convocatoria.',
        ],
        'Designaciones' => [
            'Listar' => 'Consultar designaciones.',
            'Registrar' => 'Asignar plazas y finalizar procesos.',
        ],
        'Proceso' => [
            'Listar' => 'Consultar el avance del proceso por convocatoria.',
        ],
        'Auditoria' => [
            'Listar' => 'Consultar auditorías de calificaciones.',
        ],
        'Reportes' => [
            'Listar' => 'Consultar reportes y estadísticas del proceso.',
        ],
    ];

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Este comando solo puede ejecutarse cuando APP_ENV=local o testing.');

            return CommandResult::FAILURE;
        }

        if (! $this->input->isInteractive()) {
            $this->error('La confirmación interactiva es obligatoria para aplicar cambios.');

            return CommandResult::FAILURE;
        }

        try {
            $correo = trim((string) ($this->option('correo-acceso') ?: $this->ask('Correo de acceso')));
            $validadorCorreo = Validator::make(['correo_acceso' => $correo], [
                'correo_acceso' => ['required', 'email', 'max:180'],
            ]);

            if ($validadorCorreo->fails()) {
                $this->error('El correo de acceso no es válido.');

                return CommandResult::FAILURE;
            }

            $usuariosCoincidentes = User::query()->where('correo_acceso', $correo)->limit(2)->get();

            if ($usuariosCoincidentes->count() > 1) {
                $this->error('Hay varias cuentas con ese correo de acceso; no se modificó ninguna.');

                return CommandResult::FAILURE;
            }

            $usuario = $usuariosCoincidentes->first();
            $personaNueva = null;
            $contrasena = null;
            $nombreUsuario = null;

            if ($usuario !== null) {
                if ($usuario->estado !== 'Habilitado') {
                    $this->error('La cuenta existente no está Habilitada; el comando no cambia estados.');

                    return CommandResult::FAILURE;
                }

                if ($this->option('id-persona') !== null) {
                    $this->error('No se puede cambiar la Persona asociada a una cuenta existente.');

                    return CommandResult::FAILURE;
                }
            } else {
                $nombreUsuario = trim((string) $this->ask('Nombre de usuario'));
                $validadorUsuario = Validator::make(['nombre_usuario' => $nombreUsuario], [
                    'nombre_usuario' => ['required', 'string', 'max:80', 'unique:Usuario,nombre_usuario'],
                ]);

                if ($validadorUsuario->fails()) {
                    $this->error('El nombre de usuario no es válido o ya está en uso.');

                    return CommandResult::FAILURE;
                }

                $idPersona = $this->option('id-persona');

                if ($idPersona !== null) {
                    $personaNueva = Persona::query()->find($idPersona);

                    if ($personaNueva === null) {
                        $this->error('No existe la Persona indicada.');

                        return CommandResult::FAILURE;
                    }
                } elseif ($this->choice('¿Cómo desea asociar la Persona?', [
                    'Crear una Persona nueva',
                    'Seleccionar una Persona existente',
                ]) === 'Crear una Persona nueva') {
                    $datosPersona = [
                        'numero_documento' => trim((string) $this->ask('Número de documento')),
                        'nombres' => trim((string) $this->ask('Nombres')),
                        'apellidos' => trim((string) $this->ask('Apellidos')),
                        'correo' => trim((string) $this->ask('Correo personal')),
                        'telefono' => trim((string) $this->ask('Teléfono')),
                    ];
                    $validadorPersona = Validator::make($datosPersona, [
                        'numero_documento' => ['required', 'string', 'max:30'],
                        'nombres' => ['required', 'string', 'max:120'],
                        'apellidos' => ['required', 'string', 'max:120'],
                        'correo' => ['required', 'email', 'max:180'],
                        'telefono' => ['required', 'string', 'max:30'],
                    ]);

                    if ($validadorPersona->fails()) {
                        $this->error('Los datos de Persona no cumplen las validaciones de CU1.');

                        return CommandResult::FAILURE;
                    }

                    $coincidenciaDocumento = Persona::query()
                        ->where('numero_documento', $datosPersona['numero_documento'])
                        ->first();

                    if ($coincidenciaDocumento !== null) {
                        $this->error("Ya existe una Persona con ese documento (ID {$coincidenciaDocumento->id_persona}); selecciónela mediante --id-persona.");

                        return CommandResult::FAILURE;
                    }

                    $personaNueva = new Persona($datosPersona);
                } else {
                    $personas = Persona::query()->orderBy('id_persona')->get(['id_persona', 'numero_documento', 'nombres', 'apellidos']);

                    if ($personas->isEmpty()) {
                        $this->error('No hay Personas existentes; ejecute de nuevo y elija crear una Persona.');

                        return CommandResult::FAILURE;
                    }

                    $seleccion = $this->choice(
                        'Seleccione la Persona (ID — documento — nombre)',
                        $personas->map(fn (Persona $registro): string => "{$registro->id_persona} — {$registro->numero_documento} — {$registro->nombres} {$registro->apellidos}")->all(),
                    );
                    $idPersonaSeleccionada = (int) preg_replace('/\D.*/', '', (string) $seleccion);
                    $personaNueva = $personas->firstWhere('id_persona', $idPersonaSeleccionada);
                }

                if ($personaNueva === null) {
                    $this->error('No se pudo seleccionar una Persona.');

                    return CommandResult::FAILURE;
                }

                $idPersonaExistente = $personaNueva->exists ? $personaNueva->id_persona : null;

                if ($idPersonaExistente !== null && User::query()->where('id_persona', $idPersonaExistente)->exists()) {
                    $this->error('La Persona ya tiene una cuenta de Usuario asociada.');

                    return CommandResult::FAILURE;
                }

                $contrasena = $this->secret('Contraseña (entrada oculta)');
                $confirmacion = $this->secret('Repita la contraseña');

                if (! is_string($contrasena) || mb_strlen($contrasena) < 8 || mb_strlen($contrasena) > 255 || ! hash_equals($contrasena, (string) $confirmacion)) {
                    $contrasena = null;
                    $this->error('La contraseña debe tener entre 8 y 255 caracteres y coincidir con su confirmación.');

                    return CommandResult::FAILURE;
                }
            }

            $rolActual = $usuario === null ? null : DB::table('Rol')->where('id_rol', $usuario->id_rol)->first();
            $nombreRol = $usuario === null
                ? 'Pruebas visuales local inicial'
                : (($rolActual?->descripcion === 'Rol exclusivo para pruebas visuales locales.'
                    && in_array($rolActual?->nombre, [
                        'Pruebas visuales local inicial',
                        "Pruebas visuales local {$usuario->id_usuario}",
                    ], true))
                    ? $rolActual->nombre
                    : "Pruebas visuales local {$usuario->id_usuario}");
            $descripcionRol = 'Rol exclusivo para pruebas visuales locales.';
            $rolExistente = DB::table('Rol')->where('nombre', $nombreRol)->first();

            if ($rolExistente !== null && $rolExistente->descripcion !== $descripcionRol) {
                $this->error('Ya existe un rol con el nombre reservado y una descripción diferente.');

                return CommandResult::FAILURE;
            }

            if ($rolExistente !== null && User::query()->where('id_rol', $rolExistente->id_rol)
                ->when($usuario !== null, fn ($consulta) => $consulta->where('id_usuario', '<>', $usuario->id_usuario))
                ->exists()) {
                $this->error('El rol reservado está asignado a otra cuenta; no se modificará.');

                return CommandResult::FAILURE;
            }

            $catalogos = $this->resolverCatalogos();

            if ($catalogos === null) {
                return CommandResult::FAILURE;
            }

            $plan = [];

            if ($usuario === null) {
                $plan[] = ['Crear', 'Persona y cuenta Habilitada para el acceso local (la contraseña no se mostrará).'];
            }
            if ($rolExistente === null) {
                $plan[] = ['Crear', "Rol exclusivo {$nombreRol}."];
            }
            if ($usuario === null || (int) $usuario->id_rol !== (int) ($rolExistente->id_rol ?? 0)) {
                $plan[] = ['Asignar', "La cuenta objetivo al rol local {$nombreRol}; no se alterarán otros usuarios."];
            }

            foreach (array_keys($this->privilegiosRequeridos) as $funcionalidad) {
                if (! isset($catalogos['funcionalidades'][$funcionalidad])) {
                    $plan[] = ['Crear', "Entrada de catálogo Funcionalidad «{$funcionalidad}» (catálogo vacío)."];
                }
            }
            foreach (array_unique(array_merge(...array_values(array_map(
                fn (array $acciones): array => array_keys($acciones),
                $this->privilegiosRequeridos,
            )))) as $accion) {
                if (! isset($catalogos['acciones'][$accion])) {
                    $plan[] = ['Crear', "Entrada de catálogo Acción «{$accion}» (catálogo vacío)."];
                }
            }

            foreach ($this->privilegiosRequeridos as $funcionalidad => $acciones) {
                foreach ($acciones as $accion => $descripcion) {
                    $idFuncionalidad = $catalogos['funcionalidades'][$funcionalidad] ?? null;
                    $idAccion = $catalogos['acciones'][$accion] ?? null;
                    $idAllow = DB::table('Privilegio')->where('id_funcionalidad', $idFuncionalidad)
                        ->where('id_accion', $idAccion)->whereRaw('LOWER(efecto) = ?', ['allow'])->value('id_privilegio');
                    $idDeny = $rolExistente === null ? null : DB::table('Rol_Privilegio as rp')
                        ->join('Privilegio as p', 'p.id_privilegio', '=', 'rp.id_privilegio')
                        ->where('rp.id_rol', $rolExistente->id_rol)->where('p.id_funcionalidad', $idFuncionalidad)
                        ->where('p.id_accion', $idAccion)->whereRaw('LOWER(p.efecto) = ?', ['deny'])->value('p.id_privilegio');

                    if ($idDeny !== null) {
                        $this->error("El rol local contiene Deny para {$funcionalidad}/{$accion}; se conserva la denegación.");

                        return CommandResult::FAILURE;
                    }

                    if ($idAllow === null || ! DB::table('Rol_Privilegio')->where('id_rol', $rolExistente->id_rol ?? 0)
                        ->where('id_privilegio', $idAllow)->exists()) {
                        $plan[] = ['Asignar', "Allow {$funcionalidad}/{$accion} al rol local."];
                    }
                }
            }

            if (DB::getSchemaBuilder()->hasTable('Tipo_Documento')
                && ! DB::table('Tipo_Documento')->where('nombre', 'Formulario oficial de méritos')->exists()) {
                $plan[] = ['Crear', 'Tipo documental del formulario oficial de méritos (reutilizable).'];
            }

            if ($plan === []) {
                $this->info('La cuenta ya tiene preparada su configuración local; no hay cambios pendientes.');

                return CommandResult::SUCCESS;
            }

            $this->table(['Operación', 'Cambio previsto'], $plan);

            if (! $this->confirm('¿Aplicar estos cambios a la cuenta y al rol local exclusivo?', false)) {
                $this->warn('Operación cancelada. No se realizaron cambios.');

                return CommandResult::SUCCESS;
            }

            DB::transaction(function () use ($usuario, $personaNueva, $nombreUsuario, $correo, $contrasena, $nombreRol, $descripcionRol, $catalogos): void {
                foreach (array_keys($this->privilegiosRequeridos) as $funcionalidad) {
                    $catalogos['funcionalidades'][$funcionalidad] ??= DB::table('Funcionalidad')->insertGetId([
                        'nombre' => $funcionalidad,
                        'descripcion' => "Funcionalidad {$funcionalidad}.",
                    ], 'id_funcionalidad');
                }
                foreach ($this->privilegiosRequeridos as $acciones) {
                    foreach ($acciones as $accion => $descripcion) {
                        $catalogos['acciones'][$accion] ??= DB::table('Accion')->insertGetId([
                            'nombre' => $accion,
                            'descripcion' => $descripcion,
                        ], 'id_accion');
                    }
                }

                $persona = $personaNueva;

                if ($usuario === null && ! $persona->exists) {
                    if (Persona::query()->where('numero_documento', $persona->numero_documento)->exists()) {
                        throw new \RuntimeException('El número de documento fue registrado mientras se confirmaba la operación.');
                    }
                    $persona->save();
                }

                if ($usuario === null) {
                    if (User::query()->where('nombre_usuario', $nombreUsuario)->exists()
                        || User::query()->where('correo_acceso', $correo)->exists()
                        || User::query()->where('id_persona', $persona->id_persona)->exists()) {
                        throw new \RuntimeException('Los datos de la cuenta dejaron de estar disponibles; no se creó ningún registro.');
                    }

                    $idRol = DB::table('Rol')->where('nombre', $nombreRol)->value('id_rol');

                    if ($idRol === null) {
                        $idRol = DB::table('Rol')->insertGetId([
                            'nombre' => $nombreRol,
                            'descripcion' => $descripcionRol,
                        ], 'id_rol');
                    }

                    $usuario = User::query()->create([
                        'id_persona' => $persona->id_persona,
                        'id_rol' => $idRol,
                        'nombre_usuario' => $nombreUsuario,
                        'correo_acceso' => $correo,
                        'password_hash' => Hash::make($contrasena),
                        'estado' => 'Habilitado',
                    ]);
                }

                $idRol = DB::table('Rol')->where('nombre', $nombreRol)->value('id_rol');

                if ($idRol === null) {
                    $idRol = DB::table('Rol')->insertGetId([
                        'nombre' => $nombreRol,
                        'descripcion' => $descripcionRol,
                    ], 'id_rol');
                }

                foreach ($this->privilegiosRequeridos as $funcionalidad => $acciones) {
                    foreach ($acciones as $accion => $_descripcion) {
                        $idFuncionalidad = $catalogos['funcionalidades'][$funcionalidad];
                        $idAccion = $catalogos['acciones'][$accion];
                        $idPrivilegio = DB::table('Privilegio')->where('id_funcionalidad', $idFuncionalidad)
                            ->where('id_accion', $idAccion)->whereRaw('LOWER(efecto) = ?', ['allow'])->value('id_privilegio');

                        if ($idPrivilegio === null) {
                            $idPrivilegio = DB::table('Privilegio')->insertGetId([
                                'id_funcionalidad' => $idFuncionalidad,
                                'id_accion' => $idAccion,
                                'efecto' => 'Allow',
                            ], 'id_privilegio');
                        }

                        DB::table('Rol_Privilegio')->insertOrIgnore([
                            'id_rol' => $idRol,
                            'id_privilegio' => $idPrivilegio,
                        ]);
                    }
                }

                if (DB::getSchemaBuilder()->hasTable('Tipo_Documento')) {
                    app(TipoDocumentoCu3Seeder::class)->run();
                }

                if ((int) $usuario->id_rol !== (int) $idRol) {
                    $usuario->forceFill(['id_rol' => $idRol])->save();
                }
            });

            $this->info('Acceso local preparado. La contraseña se almacenó únicamente como hash.');

            return CommandResult::SUCCESS;
        } catch (\Throwable) {
            $this->error('No se pudo preparar el acceso local. Revise los datos y la disponibilidad de la base de desarrollo.');

            return CommandResult::FAILURE;
        } finally {
            if (isset($contrasena)) {
                $contrasena = null;
            }
        }
    }

    /** @return array{funcionalidades: array<string, int>, acciones: array<string, int>}|null */
    private function resolverCatalogos(): ?array
    {
        $nombresFuncionalidad = array_keys($this->privilegiosRequeridos);
        $nombresAccion = array_values(array_unique(array_merge(...array_values(array_map(
            fn (array $acciones): array => array_keys($acciones),
            $this->privilegiosRequeridos,
        )))));
        $funcionalidades = DB::table('Funcionalidad')->pluck('id_funcionalidad', 'nombre')->all();
        $acciones = DB::table('Accion')->pluck('id_accion', 'nombre')->all();

        foreach ([
            ['tabla' => 'Funcionalidad', 'necesarios' => $nombresFuncionalidad, 'existentes' => $funcionalidades],
            ['tabla' => 'Accion', 'necesarios' => $nombresAccion, 'existentes' => $acciones],
        ] as $catalogo) {
            $faltantes = array_values(array_diff($catalogo['necesarios'], array_keys($catalogo['existentes'])));

            if ($catalogo['tabla'] === 'Accion') {
                $faltantes = array_values(array_diff($faltantes, ['Publicar', 'Validar', 'Asignar', 'Calcular']));
            } else {
                $faltantes = array_values(array_diff($faltantes, ['Meritos', 'Evaluaciones', 'Resultados', 'Designaciones']));
            }

            if (array_diff($faltantes, $catalogo['necesarios']) !== [] && DB::table($catalogo['tabla'])->exists()) {
                $this->error('El catálogo '.$catalogo['tabla'].' está parcialmente configurado; faltan: '.implode(', ', $faltantes).'. No se inventarán equivalencias.');

                return null;
            }
        }

        return ['funcionalidades' => $funcionalidades, 'acciones' => $acciones];
    }
}
