<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\RegistroActividad;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function store(LoginRequest $request, RegistroActividad $registro): JsonResponse
    {
        $user = User::query()
            ->with(['persona', 'rol'])
            ->where('nombre_usuario', $request->validated('nombre_usuario'))
            ->first();

        if ($user === null || ! Hash::check($request->validated('password'), $user->password_hash)) {
            $registro->registrar($request, 'InicioSesion', 'Fallo', 'Usuario');
            throw ValidationException::withMessages([
                'nombre_usuario' => ['Las credenciales ingresadas no son válidas.'],
            ]);
        }

        if ($user->estado !== 'Habilitado') {
            $registro->registrar($request, 'InicioSesion', 'Fallo', 'Usuario', $user->id_usuario);
            abort(403, 'La cuenta todavía no está habilitada.');
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $registro->registrar($request, 'InicioSesion', 'Exito', 'Usuario', $user->id_usuario);

        return UserResource::make($user)->response();
    }

    public function destroy(Request $request, RegistroActividad $registro): JsonResponse
    {
        $registro->registrar($request, 'CierreSesion', 'Exito', 'Usuario', $request->user()?->id_usuario);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }
}
