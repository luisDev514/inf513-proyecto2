<?php

namespace App\Http\Middleware;

use App\Services\RegistroActividad;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RegistrarActividadMiddleware
{
    public function __construct(private readonly RegistroActividad $registro) {}

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            if (! $request->is('api/paginas/visitas', 'api/reset-password')) {
                $this->registrarFallo($request);
            }

            throw $exception;
        }

        if ($request->is('api/paginas/visitas', 'api/reset-password')) {
            return $response;
        }

        $metodo = $request->method();
        $operacion = match (true) {
            $request->is('api/forgot-password') => 'RecuperacionContrasena',
            in_array($metodo, ['POST'], true) => 'Registro',
            in_array($metodo, ['PUT', 'PATCH'], true) => 'Edicion',
            $metodo === 'DELETE' => 'Eliminacion',
            default => 'Consulta',
        };
        $path = (string) $request->route()?->uri();
        $modelo = $this->modelo($path);
        $parametros = $request->route()?->parameters() ?? [];
        $id = collect($parametros)->values()->first(fn ($value) => is_numeric($value));

        $this->registro->registrar(
            $request,
            $operacion,
            $response->getStatusCode() < 400 ? 'Exito' : 'Fallo',
            $modelo,
            $id === null ? null : (int) $id,
        );

        return $response;
    }

    private function registrarFallo(Request $request): void
    {
        $path = (string) $request->route()?->uri();
        $parametros = $request->route()?->parameters() ?? [];
        $id = collect($parametros)->values()->first(fn ($value) => is_numeric($value));

        $this->registro->registrar(
            $request,
            $request->method() === 'POST' ? 'Registro' : 'Consulta',
            'Fallo',
            $this->modelo($path),
            $id === null ? null : (int) $id,
        );
    }

    private function modelo(string $path): string
    {
        $prefix = explode('/', trim(str_replace('{', '', $path), '/'))[1] ?? 'Sistema';

        return match ($prefix) {
            'usuarios', 'user', 'register', 'forgot-password', 'reset-password' => 'Usuario',
            'convocatorias' => 'Convocatoria',
            'carreras' => 'Carrera',
            'turnos' => 'Turno',
            'catalogos' => 'Catalogo',
            'postulaciones' => 'Postulacion',
            'evaluaciones' => 'Evaluacion',
            'resultados' => 'Resultado',
            'proceso' => 'Proceso',
            'reportes' => 'Reporte',
            'dashboard' => 'Dashboard',
            'busqueda-global' => 'BusquedaGlobal',
            'navegacion' => 'Privilegios',
            default => 'Sistema',
        };
    }
}
