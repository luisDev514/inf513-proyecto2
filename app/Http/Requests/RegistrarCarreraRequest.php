<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RegistrarCarreraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('privilege', ['Carreras', 'Registrar']);
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120', Rule::unique('Carrera', 'nombre')],
        ];
    }
}
