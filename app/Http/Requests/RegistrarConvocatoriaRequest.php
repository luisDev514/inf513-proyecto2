<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class RegistrarConvocatoriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('privilege', ['Convocatorias', 'Registrar']);
    }

    public function rules(): array
    {
        return [
            'numero' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'gestion' => ['required', 'integer', 'min:1', 'max:32767'],
            'fecha_apertura' => ['nullable', 'date'],
            'fecha_cierre' => ['nullable', 'date'],
            'fecha_inicio_evaluacion' => ['nullable', 'date'],
            'fecha_publicacion_resultados' => ['nullable', 'date'],
            'fecha_finalizacion' => ['nullable', 'date'],
            'max_postulaciones' => ['nullable', 'integer', 'min:1', 'max:32767'],
        ];
    }
}
