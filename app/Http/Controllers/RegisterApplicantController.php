<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterApplicantRequest;
use App\Models\Persona;
use App\Models\Postulante;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class RegisterApplicantController extends Controller
{
    public function __invoke(RegisterApplicantRequest $request): JsonResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            if (DB::connection()->getDriverName() === 'pgsql') {
                $lockKeys = [
                    'documento:'.$data['numero_documento'],
                    'usuario:'.$data['nombre_usuario'],
                ];
                sort($lockKeys);

                foreach ($lockKeys as $lockKey) {
                    DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', [$lockKey]);
                }
            }

            if (Persona::query()->where('numero_documento', $data['numero_documento'])->exists()) {
                throw ValidationException::withMessages([
                    'numero_documento' => ['Ya existe una cuenta asociada a este documento.'],
                ]);
            }

            if (User::query()->where('nombre_usuario', $data['nombre_usuario'])->exists()) {
                throw ValidationException::withMessages([
                    'nombre_usuario' => ['Este nombre de usuario ya está en uso.'],
                ]);
            }

            $applicantRole = Rol::query()->where('nombre', 'Postulante')->first();

            if ($applicantRole === null) {
                abort(503, 'El registro no está disponible en este momento.');
            }

            $persona = Persona::query()->create([
                'numero_documento' => $data['numero_documento'],
                'nombres' => $data['nombres'],
                'apellidos' => $data['apellidos'],
                'correo' => $data['correo'],
                'telefono' => $data['telefono'],
            ]);

            Postulante::query()->create(['id_persona' => $persona->id_persona]);

            User::query()->create([
                'id_persona' => $persona->id_persona,
                'id_rol' => $applicantRole->id_rol,
                'nombre_usuario' => $data['nombre_usuario'],
                'correo_acceso' => $data['correo'],
                'password_hash' => Hash::make($data['password']),
                'estado' => 'Pendiente',
            ]);
        });

        return response()->json([
            'message' => 'La solicitud de registro fue enviada y queda pendiente de validación.',
        ], 201);
    }
}
