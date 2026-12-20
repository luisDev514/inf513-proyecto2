<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class EditarCarreraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('privilege', ['Carreras', 'Editar']);
    }

    public function rules(): array
    {
        return [
            'codigo' => [
                'nullable', 'string', 'max:30',
                Rule::unique('Carrera', 'codigo')->ignore($this->route('carrera'), 'id_carrera'),
            ],
            'nombre' => [
                'required', 'string', 'max:120',
                Rule::unique('Carrera', 'nombre')->ignore($this->route('carrera'), 'id_carrera'),
            ],
        ];
    }
}
