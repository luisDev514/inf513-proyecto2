<?php

namespace App\Http\Requests;

use DateTimeImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class GuardarTurnoRequest extends FormRequest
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
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i'],
            'aula' => ['required', 'string', 'max:100', 'not_regex:/^\s*$/'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->has('hora_inicio') || $validator->errors()->has('hora_fin')) {
                return;
            }

            $inicioTexto = $this->string('hora_inicio')->toString();
            $finTexto = $this->string('hora_fin')->toString();
            $inicio = DateTimeImmutable::createFromFormat('!H:i', $inicioTexto);
            $fin = DateTimeImmutable::createFromFormat('!H:i', $finTexto);

            if ($inicio === false || $fin === false) {
                return;
            }

            if ($inicioTexto < '07:00' || $finTexto > '23:00') {
                $validator->errors()->add(
                    'hora_inicio',
                    'El turno debe estar comprendido entre las 07:00 y las 23:00.',
                );
            }

            if ($fin->getTimestamp() - $inicio->getTimestamp() !== 4 * 60 * 60) {
                $validator->errors()->add('hora_fin', 'El turno debe tener una duración exacta de cuatro horas.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hora_inicio.required' => 'Indique la hora de inicio.',
            'hora_inicio.date_format' => 'La hora de inicio debe tener el formato HH:MM.',
            'hora_fin.required' => 'Indique la hora de finalización.',
            'hora_fin.date_format' => 'La hora de finalización debe tener el formato HH:MM.',
            'aula.required' => 'Indique el aula.',
            'aula.string' => 'El aula debe ser texto.',
            'aula.max' => 'El aula no puede superar los 100 caracteres.',
            'aula.not_regex' => 'El aula no puede estar vacía.',
        ];
    }
}
