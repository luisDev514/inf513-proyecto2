<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function store(LoginRequest $request): JsonResponse
    {
        $user = User::query()
            ->with(['persona', 'rol'])
            ->where('nombre_usuario', $request->validated('nombre_usuario'))
            ->first();

        if ($user === null || ! Hash::check($request->validated('password'), $user->password_hash)) {
            throw ValidationException::withMessages([
                'nombre_usuario' => ['Las credenciales ingresadas no son válidas.'],
            ]);
        }

        if ($user->estado !== 'Habilitado') {
            abort(403, 'La cuenta todavía no está habilitada.');
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return UserResource::make($user)->response();
    }

    public function destroy(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }
}
