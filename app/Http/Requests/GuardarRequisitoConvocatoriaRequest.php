<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class GuardarRequisitoConvocatoriaRequest extends FormRequest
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
        return [
            'id_requisito' => ['sometimes', 'integer', 'exists:Requisito,id_requisito'],
            'nombre' => ['nullable', 'string', 'max:160'],
            'descripcion' => ['nullable', 'string'],
            'tipo_aplicacion' => ['required', 'string', Rule::in([
                'General',
                'Cátedra',
                'Sala de Cómputo',
            ])],
            'tipo_acreditacion' => ['nullable', 'string', 'max:40'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.string' => 'El nombre debe ser texto.',
            'nombre.max' => 'El nombre no puede superar los 160 caracteres.',
            'descripcion.string' => 'La descripción debe ser texto.',
            'tipo_aplicacion.required' => 'Seleccione el tipo de aplicación.',
            'tipo_aplicacion.string' => 'El tipo de aplicación no es válido.',
            'tipo_aplicacion.in' => 'Seleccione General, Cátedra o Sala de Cómputo.',
            'tipo_acreditacion.string' => 'El tipo de acreditación debe ser texto.',
            'tipo_acreditacion.max' => 'El tipo de acreditación no puede superar los 40 caracteres.',
        ];
    }
}
