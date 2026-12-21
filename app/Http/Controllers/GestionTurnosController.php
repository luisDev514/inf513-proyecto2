<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarTurnoRequest;
use App\Models\Aula;
use App\Models\Horario;
use App\Models\Turno;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class GestionTurnosController extends Controller
{
    public function permisos(Request $request): array
    {
        $usuario = $request->user();

        return [
            'data' => [
                'listar' => Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Listar']),
                'consultar' => Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Consultar']),
                'registrar' => Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Registrar']),
                'editar' => Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Editar']),
            ],
        ];
    }

    public function listar(Request $request)
    {
        Gate::authorize('privilege', ['Convocatorias', 'Listar']);
        $busqueda = trim((string) $request->query('busqueda', ''));

        $turnos = $this->consultaTurnos()
            ->when($busqueda !== '', fn (Builder $consulta): Builder => $consulta->whereHas(
                'aula',
                fn (Builder $aula): Builder => $aula->where('nombre', 'like', "%{$busqueda}%"),
            ))
            ->orderBy('id_turno')
            ->paginate(20)
            ->through(fn (Turno $turno): array => $this->representar($turno));

        return response()->json($turnos);
    }

    public function consultar(int $turno): array
    {
        Gate::authorize('privilege', ['Convocatorias', 'Consultar']);
        $registro = $this->consultaTurnos()->findOrFail($turno);

        return ['data' => $this->representar($registro)];
    }

    public function aulasDisponibles(Request $request)
    {
        $usuario = $request->user();
        abort_unless(
            Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Listar'])
                || Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Consultar'])
                || Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Registrar'])
                || Gate::forUser($usuario)->allows('privilege', ['Convocatorias', 'Editar']),
            403,
        );

        return response()->json(['data' => Aula::query()->orderBy('nombre')->get(['id_aula', 'nombre'])]);
    }

    public function registrar(GuardarTurnoRequest $request)
    {
        $datos = $request->validated();

        $registro = DB::transaction(function () use ($datos): Turno {
            [$horario, $aula] = $this->obtenerHorarioYAula($datos);
            $this->validarCombinacionDisponible($horario->id_horario, $aula->id_aula);

            return Turno::query()->create([
                'id_horario' => $horario->id_horario,
                'id_aula' => $aula->id_aula,
            ]);
        });

        return response()->json(['data' => $this->representar($this->consultaTurnos()->findOrFail($registro->id_turno))], 201);
    }

    public function editar(GuardarTurnoRequest $request, int $turno)
    {
        $datos = $request->validated();

        $registro = DB::transaction(function () use ($datos, $turno): Turno {
            $registro = Turno::query()->lockForUpdate()->findOrFail($turno);
            $this->asegurarNoAsignado($registro);
            [$horario, $aula] = $this->obtenerHorarioYAula($datos);
            $this->validarCombinacionDisponible(
                $horario->id_horario,
                $aula->id_aula,
                $registro->id_turno,
            );

            $registro->forceFill([
                'id_horario' => $horario->id_horario,
                'id_aula' => $aula->id_aula,
            ])->save();

            return $registro;
        });

        return response()->json(['data' => $this->representar($this->consultaTurnos()->findOrFail($registro->id_turno))]);
    }

    private function consultaTurnos(): Builder
    {
        return Turno::query()
            ->with([
                'horario:id_horario,hora_inicio,hora_fin',
                'aula:id_aula,nombre',
            ])
            ->withCount('ofertaTurnos')
            ->withCount([
                'ofertaTurnos',
            ])
            ->selectSub(
                fn (QueryBuilder $consulta): QueryBuilder => $consulta
                    ->from('Designacion as d')
                    ->join('Oferta_Turno as ot', 'ot.id_oferta_turno', '=', 'd.id_oferta_turno')
                    ->whereColumn('ot.id_turno', 'Turno.id_turno')
                    ->selectRaw('count(*)'),
                'designaciones_count',
            );
    }

    /**
     * @param  array{hora_inicio: string, hora_fin: string, id_aula: int}  $datos
     * @return array{Horario, Aula}
     */
    private function obtenerHorarioYAula(array $datos): array
    {
        $horario = Horario::query()->firstOrCreate([
            'hora_inicio' => $datos['hora_inicio'].':00',
            'hora_fin' => $datos['hora_fin'].':00',
        ]);
        $aula = Aula::query()->findOrFail($datos['id_aula']);

        return [$horario, $aula];
    }

    private function validarCombinacionDisponible(int $horario, int $aula, ?int $turnoActual = null): void
    {
        $consulta = Turno::query()
            ->where('id_horario', $horario)
            ->where('id_aula', $aula)
            ->when($turnoActual !== null, fn (Builder $consulta): Builder => $consulta->where('id_turno', '!=', $turnoActual));

        if ($consulta->exists()) {
            throw ValidationException::withMessages([
                'id_aula' => ['Ya existe un turno con el mismo horario y aula.'],
            ]);
        }
    }

    private function asegurarNoAsignado(Turno $turno): void
    {
        if ($turno->ofertaTurnos()->exists()) {
            abort(409, 'No se puede editar un turno que ya está asociado a una oferta o designación.');
        }
    }

    /**
     * @return array<string, int|string|bool>
     */
    private function representar(Turno $turno): array
    {
        return [
            'id_turno' => (int) $turno->id_turno,
            'id_horario' => (int) $turno->id_horario,
            'id_aula' => (int) $turno->id_aula,
            'hora_inicio' => substr((string) $turno->horario?->hora_inicio, 0, 5),
            'hora_fin' => substr((string) $turno->horario?->hora_fin, 0, 5),
            'aula' => (string) $turno->aula?->nombre,
            'cantidad_ofertas' => (int) $turno->oferta_turnos_count,
            'cantidad_designaciones' => (int) $turno->designaciones_count,
            'editable' => (int) $turno->oferta_turnos_count === 0,
        ];
    }
}
