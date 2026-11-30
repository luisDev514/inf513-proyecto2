<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RegistrarUsuarioInstitucionalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('privilege', ['Usuarios', 'Registrar']);
    }

    public function rules(): array
    {
        return [
            'id_persona' => ['required', 'integer', 'exists:Persona,id_persona', 'unique:Usuario,id_persona'],
            'id_rol' => ['required', 'integer', 'exists:Rol,id_rol'],
            'nombre_usuario' => ['required', 'string', 'max:80', Rule::unique('Usuario', 'nombre_usuario')],
            'correo_acceso' => ['required', 'email', 'max:180'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ];
    }
}
