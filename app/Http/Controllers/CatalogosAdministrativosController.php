<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CatalogosAdministrativosController extends Controller
{
    private const CATALOGS = [
        'materias' => ['table' => 'Materia', 'key' => 'id_materia', 'privilege' => 'Materias', 'fields' => ['codigo' => ['nullable', 'string', 'max:30'], 'nombre' => ['required', 'string', 'max:150']], 'references' => [['Oferta_Catedra', 'id_materia'], ['Carrera_materia', 'id_materia']]],
        'aulas' => ['table' => 'Aula', 'key' => 'id_aula', 'privilege' => 'Aulas', 'fields' => ['nombre' => ['required', 'string', 'max:100']], 'references' => [['Turno', 'id_aula']]],
        'tipos-laboratorio' => ['table' => 'Tipo_Laboratorio', 'key' => 'id_tipo_laboratorio', 'privilege' => 'TiposLaboratorio', 'fields' => ['nombre' => ['required', 'string', 'max:100']], 'references' => [['Oferta_Sala_Computo', 'id_tipo_laboratorio']]],
        'tipos-documentales' => ['table' => 'Tipo_Documento', 'key' => 'id_tipo_documento', 'privilege' => 'TiposDocumentales', 'fields' => ['nombre' => ['required', 'string', 'max:150'], 'descripcion' => ['nullable', 'string', 'max:255']], 'references' => [['Documento_Postulacion', 'id_tipo_documento']]],
        'requisitos' => ['table' => 'Requisito', 'key' => 'id_requisito', 'privilege' => 'Requisitos', 'fields' => ['nombre' => ['required', 'string', 'max:160'], 'descripcion' => ['nullable', 'string'], 'tipo_aplicacion' => ['nullable', 'string', 'max:30'], 'tipo_acreditacion' => ['nullable', 'string', 'max:40']], 'references' => [['Convocatoria_Requisito', 'id_requisito']]],
    ];

    public function permisos(Request $request): array
    {
        $user = $request->user();
        $result = [];
        foreach (self::CATALOGS as $slug => $catalog) {
            $result[$slug] = [
                'listar' => Gate::forUser($user)->allows('privilege', [$catalog['privilege'], 'Listar']),
                'registrar' => Gate::forUser($user)->allows('privilege', [$catalog['privilege'], 'Registrar']),
                'editar' => Gate::forUser($user)->allows('privilege', [$catalog['privilege'], 'Editar']),
            ];
        }
        $result['areas-conocimiento'] = [
            'listar' => Gate::forUser($user)->allows('privilege', ['AreasConocimiento', 'Listar']),
            'registrar' => Gate::forUser($user)->allows('privilege', ['AreasConocimiento', 'Registrar']),
            'editar' => Gate::forUser($user)->allows('privilege', ['AreasConocimiento', 'Editar']),
        ];

        return ['data' => $result];
    }

    public function listar(string $catalogo)
    {
        $config = $this->catalogo($catalogo);
        Gate::authorize('privilege', [$config['privilege'], 'Listar']);

        return DB::table($config['table'])->orderBy($config['key'])->paginate(20);
    }

    public function registrar(Request $request, string $catalogo)
    {
        $config = $this->catalogo($catalogo);
        Gate::authorize('privilege', [$config['privilege'], 'Registrar']);
        $data = $request->validate($this->reglas($config));
        $id = DB::table($config['table'])->insertGetId($data, $config['key']);

        return response()->json(['data' => DB::table($config['table'])->where($config['key'], $id)->first()], 201);
    }

    public function consultar(string $catalogo, int $id)
    {
        $config = $this->catalogo($catalogo);
        Gate::authorize('privilege', [$config['privilege'], 'Listar']);

        return response()->json(['data' => DB::table($config['table'])->where($config['key'], $id)->firstOrFail()]);
    }

    public function editar(Request $request, string $catalogo, int $id)
    {
        $config = $this->catalogo($catalogo);
        Gate::authorize('privilege', [$config['privilege'], 'Editar']);
        $record = DB::table($config['table'])->where($config['key'], $id)->firstOrFail();
        $hasReferences = collect($config['references'])->contains(fn (array $reference): bool => DB::table($reference[0])->where($reference[1], $id)->exists());
        abort_if($hasReferences, 409,
            'El registro participa en operaciones existentes y no puede editarse.');
        $data = $request->validate($this->reglas($config));
        DB::table($config['table'])->where($config['key'], $id)->update($data);

        return response()->json(['data' => DB::table($config['table'])->where($config['key'], $id)->first()]);
    }

    private function catalogo(string $slug): array
    {
        abort_unless(isset(self::CATALOGS[$slug]), 404);

        return self::CATALOGS[$slug];
    }

    private function reglas(array $config): array
    {
        $reglas = $config['fields'];
        if ($config['privilege'] === 'Requisitos') {
            $reglas['tipo_aplicacion'][] = Rule::in(['General', 'Cátedra', 'Sala de Cómputo']);
            $reglas['tipo_acreditacion'][] = Rule::in(['Interna', 'Documental', 'Externa']);
        }

        return $reglas;
    }
}
