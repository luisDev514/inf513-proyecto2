<?php

namespace App\Http\Controllers;

use App\Models\AreaConocimiento;
use App\Models\Carrera;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class GestionCatalogosCu2Controller extends Controller
{
    public function materiasCarrera(int $carrera)
    {
        Gate::authorize('privilege', ['Carreras', 'Listar']);
        Carrera::query()->findOrFail($carrera);

        return DB::table('Carrera_materia as cm')
            ->join('Materia as m', 'm.id_materia', '=', 'cm.id_materia')
            ->where('cm.id_carrera', $carrera)->orderBy('m.nombre')
            ->select('m.id_materia', 'm.codigo', 'm.nombre')->paginate(20);
    }

    public function asociarMateria(Request $request, int $carrera)
    {
        Gate::authorize('privilege', ['Carreras', 'Editar']);
        Carrera::query()->findOrFail($carrera);
        $datos = $request->validate(['id_materia' => ['required', 'integer', 'exists:Materia,id_materia']]);
        DB::table('Carrera_materia')->insertOrIgnore(['id_carrera' => $carrera, 'id_materia' => $datos['id_materia']]);

        return $this->materiasCarrera($carrera);
    }

    public function materiasDisponibles(int $carrera)
    {
        Gate::authorize('privilege', ['Carreras', 'Listar']);
        Carrera::query()->findOrFail($carrera);

        return response()->json(['data' => DB::table('Materia')->orderBy('nombre')->get(['id_materia', 'codigo', 'nombre'])]);
    }

    public function desasociarMateria(Request $request, int $carrera)
    {
        Gate::authorize('privilege', ['Carreras', 'Editar']);
        Carrera::query()->findOrFail($carrera);
        $datos = $request->validate(['id_materia' => ['required', 'integer', 'exists:Materia,id_materia']]);
        abort_if(DB::table('Oferta_Catedra')->where('id_materia', $datos['id_materia'])->exists(), 409,
            'La materia está utilizada por ofertas y no se puede desasociar.');
        DB::table('Carrera_materia')->where('id_carrera', $carrera)->where('id_materia', $datos['id_materia'])->delete();

        return $this->materiasCarrera($carrera);
    }

    public function areas()
    {
        Gate::authorize('privilege', ['AreasConocimiento', 'Listar']);

        return AreaConocimiento::query()->orderBy('nombre')->paginate(20);
    }

    public function area(int $area)
    {
        Gate::authorize('privilege', ['AreasConocimiento', 'Listar']);

        return response()->json(['data' => AreaConocimiento::query()->findOrFail($area)]);
    }

    public function registrarArea(Request $request)
    {
        Gate::authorize('privilege', ['AreasConocimiento', 'Registrar']);
        $data = $request->validate(['nombre' => ['required', 'string', 'max:150', 'unique:Area_conocimiento,nombre']]);

        return response()->json(['data' => AreaConocimiento::query()->create($data)], 201);
    }

    public function editarArea(Request $request, int $area)
    {
        Gate::authorize('privilege', ['AreasConocimiento', 'Editar']);
        $registro = AreaConocimiento::query()->findOrFail($area);
        $data = $request->validate(['nombre' => ['required', 'string', 'max:150', Rule::unique('Area_conocimiento', 'nombre')->ignore($area, 'id_area_conocimiento')]]);
        $registro->update($data);

        return response()->json(['data' => $registro->refresh()]);
    }
}
