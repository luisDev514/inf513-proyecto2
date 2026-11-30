<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class GuardarOfertaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $accion = $this->isMethod('post') ? 'Registrar' : 'Editar';

        return Gate::allows('privilege', ['Convocatorias', $accion]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $esCatedra = $this->input('tipo') === 'Catedra';
        $esSalaComputo = $this->input('tipo') === 'SalaComputo';

        return [
            'tipo' => ['required', Rule::in(['Catedra', 'SalaComputo'])],
            'cantidad_plazas' => ['required', 'integer', 'min:1', 'max:32767'],
            'id_materia' => [
                $esCatedra ? 'required' : 'prohibited',
                'integer',
                Rule::exists('Materia', 'id_materia'),
            ],
            'id_tipo_laboratorio' => [
                $esSalaComputo ? 'required' : 'prohibited',
                'integer',
                Rule::exists('Tipo_Laboratorio', 'id_tipo_laboratorio'),
            ],
            'areas' => [
                $esSalaComputo ? 'required' : 'prohibited',
                'array',
                'min:1',
            ],
            'areas.*.id_area_conocimiento' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('Area_conocimiento', 'id_area_conocimiento'),
            ],
            'areas.*.ponderacion' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
        ];
    }

    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->input('tipo') !== 'SalaComputo' || $validator->errors()->has('areas')) {
                return;
            }

            $areas = $this->input('areas');

            if (! is_array($areas) || $areas === []) {
                return;
            }

            foreach (array_keys($areas) as $indice) {
                if ($validator->errors()->has("areas.{$indice}.ponderacion")
                    || $validator->errors()->has("areas.{$indice}.id_area_conocimiento")) {
                    return;
                }
            }

            $centimos = array_sum(array_map(
                fn (array $area): int => (int) round(((float) $area['ponderacion']) * 100),
                $areas,
            ));

            if ($centimos !== 10000) {
                $validator->errors()->add('areas', 'La suma de las ponderaciones debe ser exactamente 100 %.');
            }
        }];
    }
}
