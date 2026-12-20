<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class BusquedaGlobalService
{
    private const TIPOS = [
        'usuarios' => 'Usuarios',
        'docentes' => 'Docentes',
        'carreras' => 'Carreras',
        'materias' => 'Materias',
        'areas-conocimiento' => 'Áreas de conocimiento',
        'aulas' => 'Aulas',
        'tipos-laboratorio' => 'Tipos de laboratorio',
        'tipos-documentales' => 'Tipos documentales',
        'requisitos' => 'Requisitos',
        'convocatorias' => 'Convocatorias',
        'ofertas' => 'Ofertas de auxiliatura',
        'turnos' => 'Turnos',
        'postulaciones' => 'Postulaciones propias o en revisión',
    ];

    /** @var array<string, bool> */
    private array $permisos = [];

    /** @return list<string> */
    public static function tipos(): array
    {
        return array_keys(self::TIPOS);
    }

    public function buscar(User $usuario, string $consulta, ?string $tipoSeleccionado, int $pagina = 1): array
    {
        $tipos = $tipoSeleccionado ? [$tipoSeleccionado] : array_keys(self::TIPOS);
        $grupos = [];
        $totalEncontrados = 0;

        foreach ($tipos as $tipo) {
            $definicion = $this->consultaPorTipo($tipo, $consulta, $usuario);
            if ($definicion === null) {
                abort_if($tipoSeleccionado !== null, 403, 'No tiene permiso para buscar en este módulo.');

                continue;
            }

            $consultaTipo = $definicion['consulta'];
            $total = (clone $consultaTipo)->count();
            if ($total === 0) {
                if ($tipoSeleccionado !== null) {
                    return ['data' => [], 'meta' => [
                        'consulta' => $consulta,
                        'tipo' => $tipo,
                        'pagina' => 1,
                        'ultima_pagina' => 1,
                        'total' => 0,
                    ]];
                }

                continue;
            }

            if ($tipoSeleccionado !== null) {
                $paginador = $consultaTipo->orderBy($definicion['orden'])->paginate(15, ['*'], 'page', $pagina)->through(
                    fn (object $fila): array => $this->representar($tipo, $fila, $usuario),
                );
                $grupos[] = [
                    'tipo' => $tipo,
                    'etiqueta' => self::TIPOS[$tipo],
                    'resultados' => $paginador->items(),
                    'hay_mas' => false,
                ];

                return ['data' => $grupos, 'meta' => [
                    'consulta' => $consulta,
                    'tipo' => $tipo,
                    'pagina' => $paginador->currentPage(),
                    'ultima_pagina' => $paginador->lastPage(),
                    'total' => $paginador->total(),
                ]];
            }

            $totalEncontrados += $total;

            $grupos[] = [
                'tipo' => $tipo,
                'etiqueta' => self::TIPOS[$tipo],
                'resultados' => $consultaTipo->orderBy($definicion['orden'])->limit(5)->get()
                    ->map(fn (object $fila): array => $this->representar($tipo, $fila, $usuario))
                    ->values(),
                'hay_mas' => $total > 5,
            ];
        }

        return ['data' => $grupos, 'meta' => [
            'consulta' => $consulta,
            'tipo' => null,
            'pagina' => null,
            'ultima_pagina' => null,
            'total' => $totalEncontrados,
        ]];
    }

    /** @return array{consulta: Builder, orden: string}|null */
    private function consultaPorTipo(string $tipo, string $termino, User $usuario): ?array
    {
        $patron = "%{$termino}%";

        return match ($tipo) {
            'usuarios' => $this->tiene($usuario, 'Usuarios', 'Listar')
                ? ['consulta' => DB::table('Usuario as u')->join('Persona as p', 'p.id_persona', '=', 'u.id_persona')
                    ->leftJoin('Rol as r', 'r.id_rol', '=', 'u.id_rol')
                    ->where(function (Builder $q) use ($termino): void {
                        $this->whereTokens($q, ['p.nombres', 'p.apellidos', 'u.nombre_usuario'], $termino);
                    })
                    ->select('u.id_usuario as id', 'u.nombre_usuario', 'r.nombre as rol', 'p.nombres', 'p.apellidos'),
                    'orden' => 'p.apellidos']
                : null,
            'docentes' => ($this->tiene($usuario, 'Usuarios', 'Listar') || $this->tiene($usuario, 'Usuarios', 'Registrar'))
                ? ['consulta' => DB::table('Docente as d')->join('Persona as p', 'p.id_persona', '=', 'd.id_persona')
                    ->where(function (Builder $q) use ($termino): void {
                        $this->whereTokens($q, ['p.nombres', 'p.apellidos'], $termino);
                    })
                    ->select('d.id_persona as id', 'p.nombres', 'p.apellidos'), 'orden' => 'p.apellidos']
                : null,
            'carreras' => $this->tiene($usuario, 'Carreras', 'Listar')
                ? ['consulta' => DB::table('Carrera')->where(function (Builder $q) use ($termino): void {
                    $this->whereTokens($q, ['nombre', 'codigo'], $termino);
                })
                    ->select('id_carrera as id', 'codigo', 'nombre'), 'orden' => 'nombre']
                : null,
            'materias' => $this->catalogo($usuario, 'Materias', 'Materia', 'id_materia', ['nombre', 'codigo'], $termino),
            'areas-conocimiento' => $this->catalogo($usuario, 'AreasConocimiento', 'Area_conocimiento', 'id_area_conocimiento', ['nombre'], $termino),
            'aulas' => $this->catalogo($usuario, 'Aulas', 'Aula', 'id_aula', ['nombre'], $termino),
            'tipos-laboratorio' => $this->catalogo($usuario, 'TiposLaboratorio', 'Tipo_Laboratorio', 'id_tipo_laboratorio', ['nombre'], $termino),
            'tipos-documentales' => $this->catalogo($usuario, 'TiposDocumentales', 'Tipo_Documento', 'id_tipo_documento', ['nombre'], $termino),
            'requisitos' => $this->catalogo($usuario, 'Requisitos', 'Requisito', 'id_requisito', ['nombre', 'descripcion'], $termino),
            'convocatorias' => $this->convocatorias($usuario, $termino, $patron),
            'ofertas' => $this->ofertas($usuario, $termino, $patron),
            'turnos' => $this->turnos($usuario, $termino),
            'postulaciones' => $this->postulaciones($usuario, $termino),
            default => null,
        };
    }

    /** @param list<string> $campos
     * @return array{consulta: Builder, orden: string}|null
     */
    private function catalogo(User $usuario, string $funcionalidad, string $tabla, string $clave, array $campos, string $termino): ?array
    {
        if (! $this->tiene($usuario, $funcionalidad, 'Listar')) {
            return null;
        }

        $consulta = DB::table($tabla)->where(function (Builder $q) use ($campos, $termino): void {
            $this->whereTokens($q, $campos, $termino);
        });

        return ['consulta' => $consulta->select("{$clave} as id", ...$campos), 'orden' => $campos[0]];
    }

    /** @return array{consulta: Builder, orden: string}|null */
    private function convocatorias(User $usuario, string $termino, string $patron): ?array
    {
        if (! $this->tiene($usuario, 'Convocatorias', 'Listar')) {
            return null;
        }

        $consulta = DB::table('Convocatoria')->where(function (Builder $q) use ($termino): void {
            $this->whereTokens($q, ['estado'], $termino);
            if (ctype_digit($termino)) {
                $q->orWhere('numero', (int) $termino)->orWhere('gestion', (int) $termino);
            }
        });

        return ['consulta' => $consulta->select('id_convocatoria as id', 'numero', 'gestion', 'estado'), 'orden' => 'gestion'];
    }

    /** @return array{consulta: Builder, orden: string}|null */
    private function ofertas(User $usuario, string $termino, string $patron): ?array
    {
        $administrativo = $this->tiene($usuario, 'Convocatorias', 'Listar');
        $postulante = ! $administrativo && $this->tiene($usuario, 'Postulaciones', 'Listar')
            && DB::table('Postulante')->where('id_persona', $usuario->id_persona)->exists();
        if (! $administrativo && ! $postulante) {
            return null;
        }

        $consulta = DB::table('Oferta_auxiliatura as o')
            ->join('Convocatoria as c', 'c.id_convocatoria', '=', 'o.id_convocatoria')
            ->leftJoin('Oferta_Catedra as oc', 'oc.id_oferta', '=', 'o.id_oferta')
            ->leftJoin('Materia as m', 'm.id_materia', '=', 'oc.id_materia')
            ->leftJoin('Oferta_Sala_Computo as os', 'os.id_oferta', '=', 'o.id_oferta')
            ->leftJoin('Tipo_Laboratorio as tl', 'tl.id_tipo_laboratorio', '=', 'os.id_tipo_laboratorio')
            ->where(function (Builder $q) use ($termino): void {
                $this->whereTokens($q, ['m.nombre', 'm.codigo', 'tl.nombre', 'c.estado'], $termino);
                if (ctype_digit($termino)) {
                    $q->orWhere('c.numero', (int) $termino)->orWhere('c.gestion', (int) $termino);
                }
            });

        if ($postulante) {
            $consulta->whereRaw('LOWER(TRIM(c.estado)) = ?', ['publicada'])
                ->where(fn (Builder $q) => $q->whereNull('c.fecha_apertura')->orWhere('c.fecha_apertura', '<=', now()))
                ->where(fn (Builder $q) => $q->whereNull('c.fecha_cierre')->orWhere('c.fecha_cierre', '>=', now()))
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('Postulacion as p')
                    ->whereColumn('p.id_oferta', 'o.id_oferta')->where('p.id_postulante', $usuario->id_persona));
        }

        $consulta->select('o.id_oferta as id', 'o.id_convocatoria', 'c.numero', 'c.gestion', 'o.cantidad_plazas',
            'm.nombre as materia', 'm.codigo', 'tl.nombre as laboratorio');

        return ['consulta' => $consulta, 'orden' => 'o.id_oferta'];
    }

    /** @return array{consulta: Builder, orden: string}|null */
    private function turnos(User $usuario, string $termino): ?array
    {
        if (! $this->tiene($usuario, 'Convocatorias', 'Listar')) {
            return null;
        }

        return ['consulta' => DB::table('Turno as t')->join('Aula as a', 'a.id_aula', '=', 't.id_aula')
            ->join('Horario as h', 'h.id_horario', '=', 't.id_horario')
            ->where(function (Builder $q) use ($termino): void {
                $this->whereTokens($q, ['a.nombre'], $termino);
            })
            ->select('t.id_turno as id', 'a.nombre as aula', 'h.hora_inicio', 'h.hora_fin'), 'orden' => 't.id_turno'];
    }

    /** @return array{consulta: Builder, orden: string}|null */
    private function postulaciones(User $usuario, string $termino): ?array
    {
        $revisor = $this->tiene($usuario, 'Postulaciones', 'Validar');
        $postulante = ! $revisor && $this->tiene($usuario, 'Postulaciones', 'Listar')
            && DB::table('Postulante')->where('id_persona', $usuario->id_persona)->exists();
        if (! $revisor && ! $postulante) {
            return null;
        }

        $consulta = DB::table('Postulacion as p')
            ->join('Persona as pe', 'pe.id_persona', '=', 'p.id_postulante')
            ->join('Oferta_auxiliatura as o', 'o.id_oferta', '=', 'p.id_oferta')
            ->join('Convocatoria as c', 'c.id_convocatoria', '=', 'o.id_convocatoria')
            ->leftJoin('Oferta_Catedra as oc', 'oc.id_oferta', '=', 'o.id_oferta')
            ->leftJoin('Materia as m', 'm.id_materia', '=', 'oc.id_materia')
            ->leftJoin('Oferta_Sala_Computo as os', 'os.id_oferta', '=', 'o.id_oferta')
            ->leftJoin('Tipo_Laboratorio as tl', 'tl.id_tipo_laboratorio', '=', 'os.id_tipo_laboratorio')
            ->where(function (Builder $q) use ($termino): void {
                $this->whereTokens($q, ['pe.nombres', 'pe.apellidos', 'm.nombre', 'tl.nombre', 'p.estado_habilitacion'], $termino);
            });
        if ($postulante) {
            $consulta->where('p.id_postulante', $usuario->id_persona);
        }

        return ['consulta' => $consulta->select('p.id_postulacion as id', 'p.estado_habilitacion', 'c.numero', 'c.gestion',
            'pe.nombres', 'pe.apellidos', 'm.nombre as materia', 'tl.nombre as laboratorio'), 'orden' => 'p.id_postulacion'];
    }

    private function representar(string $tipo, object $fila, User $usuario): array
    {
        $nombre = trim(($fila->nombres ?? '').' '.($fila->apellidos ?? ''));
        $esRevisor = $this->tiene($usuario, 'Postulaciones', 'Validar');

        return match ($tipo) {
            'usuarios' => [
                'id' => $fila->id, 'titulo' => $nombre !== '' ? $nombre : $fila->nombre_usuario,
                'detalle' => "Usuario {$fila->nombre_usuario}".($fila->rol ? " · {$fila->rol}" : ''),
                'ruta' => $this->tiene($usuario, 'Usuarios', 'Consultar') ? "/usuarios?detalle={$fila->id}" : '/usuarios',
            ],
            'docentes' => [
                'id' => $fila->id, 'titulo' => $nombre, 'detalle' => "Docente · persona {$fila->id}",
                'ruta' => $this->tiene($usuario, 'Usuarios', 'Editar') ? "/usuarios/docentes/{$fila->id}/editar" : '/usuarios/docentes',
            ],
            'carreras' => [
                'id' => $fila->id, 'titulo' => $fila->nombre,
                'detalle' => $fila->codigo ? "Código {$fila->codigo}" : "Carrera · {$fila->id}",
                'ruta' => $this->tiene($usuario, 'Carreras', 'Editar') ? "/carreras/{$fila->id}/editar" : '/carreras',
            ],
            'materias' => $this->registroCatalogo($tipo, $fila, 'materias'),
            'areas-conocimiento' => $this->registroCatalogo($tipo, $fila, 'areas-conocimiento'),
            'aulas' => $this->registroCatalogo($tipo, $fila, 'aulas'),
            'tipos-laboratorio' => $this->registroCatalogo($tipo, $fila, 'tipos-laboratorio'),
            'tipos-documentales' => $this->registroCatalogo($tipo, $fila, 'tipos-documentales'),
            'requisitos' => $this->registroCatalogo($tipo, $fila, 'requisitos'),
            'convocatorias' => [
                'id' => $fila->id, 'titulo' => "Convocatoria {$fila->numero}/{$fila->gestion}",
                'detalle' => $fila->estado ?? 'Estado sin definir',
                'ruta' => $this->tiene($usuario, 'Convocatorias', 'Consultar') || $this->tiene($usuario, 'Convocatorias', 'Editar')
                    ? "/convocatorias/{$fila->id}" : '/convocatorias',
            ],
            'ofertas' => [
                'id' => $fila->id, 'titulo' => $fila->materia ?: ($fila->laboratorio ?: "Oferta {$fila->id}"),
                'detalle' => "Convocatoria {$fila->numero}/{$fila->gestion} · {$fila->cantidad_plazas} plazas",
                'ruta' => $this->tiene($usuario, 'Convocatorias', 'Listar')
                    ? ($this->tiene($usuario, 'Convocatorias', 'Consultar')
                        ? "/convocatorias/{$fila->id_convocatoria}/ofertas?oferta={$fila->id}"
                        : "/convocatorias/{$fila->id_convocatoria}/ofertas")
                    : "/postulaciones/ofertas/{$fila->id}",
            ],
            'turnos' => [
                'id' => $fila->id, 'titulo' => "Turno {$fila->id}",
                'detalle' => "Aula {$fila->aula} · {$fila->hora_inicio}–{$fila->hora_fin}",
                'ruta' => $this->tiene($usuario, 'Convocatorias', 'Consultar') ? "/turnos/{$fila->id}" : '/turnos',
            ],
            'postulaciones' => [
                'id' => $fila->id,
                'titulo' => $fila->materia ?: ($fila->laboratorio ?: "Postulación {$fila->id}"),
                'detalle' => $esRevisor
                    ? "{$nombre} · Convocatoria {$fila->numero}/{$fila->gestion} · ".($fila->estado_habilitacion ?? 'Pendiente')
                    : "Convocatoria {$fila->numero}/{$fila->gestion} · ".($fila->estado_habilitacion ?? 'Pendiente'),
                'ruta' => $esRevisor ? "/postulaciones/gestion/{$fila->id}" : '/mis-postulaciones',
            ],
            default => [],
        };
    }

    private function registroCatalogo(string $tipo, object $fila, string $catalogo): array
    {
        $titulo = $fila->nombre ?? $fila->descripcion ?? "Registro {$fila->id}";
        $detalle = $tipo === 'materias' && $fila->codigo ? "Código {$fila->codigo}" : self::TIPOS[$tipo]." · {$fila->id}";
        $ruta = $tipo === 'areas-conocimiento' ? "/areas-conocimiento/{$fila->id}" : "/catalogos/{$catalogo}/{$fila->id}";

        return ['id' => $fila->id, 'titulo' => $titulo, 'detalle' => $detalle, 'ruta' => $ruta];
    }

    private function tiene(User $usuario, string $funcionalidad, string $accion): bool
    {
        $clave = "{$funcionalidad}:{$accion}";
        $this->permisos[$clave] ??= Gate::forUser($usuario)->allows('privilege', [$funcionalidad, $accion]);

        return $this->permisos[$clave];
    }

    /** @param list<string> $campos */
    private function whereTokens(Builder $consulta, array $campos, string $termino): void
    {
        foreach (preg_split('/\s+/u', trim($termino), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $token) {
            $patron = "%{$token}%";
            $consulta->where(function (Builder $coincidencias) use ($campos, $patron): void {
                foreach ($campos as $indice => $campo) {
                    $metodo = $indice === 0 ? 'whereLike' : 'orWhereLike';
                    $coincidencias->{$metodo}($campo, $patron);
                }
            });
        }
    }
}
