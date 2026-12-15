<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class GuardarDocenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $accion = $this->isMethod('post') ? 'Registrar' : 'Editar';

        return Gate::allows('privilege', ['Usuarios', $accion]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $numeroDocumento = Rule::unique('Persona', 'numero_documento');
        if ($this->route('persona') !== null) {
            $numeroDocumento->ignore((int) $this->route('persona'), 'id_persona');
        }

        return [
            'numero_documento' => ['required', 'string', 'max:30', $numeroDocumento],
            'nombres' => ['required', 'string', 'max:120'],
            'apellidos' => ['required', 'string', 'max:120'],
            'correo' => ['required', 'email', 'max:180'],
            'telefono' => ['required', 'string', 'max:30'],
        ];
    }
}
