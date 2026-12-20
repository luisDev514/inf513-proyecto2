<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\RegistroActividad;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;

class PasswordRecoveryController extends Controller
{
    public function solicitar(Request $request)
    {
        $request->validate(['correo_acceso' => ['required', 'email', 'max:180']]);

        try {
            Password::broker('users')->sendResetLink(['correo_acceso' => $request->string('correo_acceso')->toString()]);
        } catch (\Throwable $exception) {
            Log::error('No se pudo enviar una notificación de recuperación de contraseña.', [
                'exception' => $exception::class,
            ]);
        }

        return response()->json(['message' => 'Si la cuenta existe, recibirá instrucciones para restablecer su contraseña.']);
    }

    public function restablecer(Request $request, RegistroActividad $registro)
    {
        $data = $request->validate([
            'correo_acceso' => ['required', 'email', 'max:180'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ]);

        $status = Password::broker('users')->reset($data, function ($user, string $password): void {
            $user->forceFill(['password_hash' => Hash::make($password)])->save();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            $registro->registrar($request, 'RestablecimientoContrasena', 'Fallo', 'Usuario');

            return response()->json(['message' => 'El enlace no es válido, expiró o ya fue utilizado.'], 422);
        }

        $usuarioId = User::query()->where('correo_acceso', $data['correo_acceso'])->value('id_usuario');
        $registro->registrar($request, 'RestablecimientoContrasena', 'Exito', 'Usuario', $usuarioId);

        return response()->json(['message' => 'La contraseña se restableció correctamente.']);
    }
}
