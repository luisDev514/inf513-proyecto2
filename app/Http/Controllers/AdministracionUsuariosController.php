<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarDocenteRequest;
use App\Http\Requests\RegistrarUsuarioInstitucionalRequest;
use App\Http\Resources\UserResource;
use App\Models\Docente;
use App\Models\Persona;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AdministracionUsuariosController extends Controller
{
    public function permisos(Request $request)
    {
        $usuario = $request->user();

        return response()->json(['data' => [
            'listar' => Gate::forUser($usuario)->allows('privilege', ['Usuarios', 'Listar']),
            'consultar' => Gate::forUser($usuario)->allows('privilege', ['Usuarios', 'Consultar']),
            'registrar' => Gate::forUser($usuario)->allows('privilege', ['Usuarios', 'Registrar']),
            'editar' => Gate::forUser($usuario)->allows('privilege', ['Usuarios', 'Editar']),
            'docentes' => Gate::forUser($usuario)->allows('privilege', ['Usuarios', 'Listar'])
                || Gate::forUser($usuario)->allows('privilege', ['Usuarios', 'Registrar']),
            'validar' => Gate::forUser($usuario)->allows('privilege', ['Usuarios', 'Validar']),
        ]]);
    }

    public function listar(Request $request)
    {
        Gate::authorize('privilege', ['Usuarios', 'Listar']);

        $usuarios = User::query()->with(['persona', 'rol'])->orderBy('id_usuario')->paginate(20);

        return UserResource::collection($usuarios);
    }

    public function consultar(int $id)
    {
        Gate::authorize('privilege', ['Usuarios', 'Consultar']);

        return UserResource::make(User::query()->with(['persona', 'rol'])->findOrFail($id));
    }

    public function registrarInstitucional(RegistrarUsuarioInstitucionalRequest $request)
    {
        Gate::authorize('privilege', ['Usuarios', 'Registrar']);
        $data = $request->validated();
        $actor = $request->user();

        if (Persona::query()->whereKey($data['id_persona'])->value('id_persona') === $actor->id_persona) {
            throw ValidationException::withMessages(['id_persona' => ['No puede registrar su propia cuenta.']]);
        }

        $user = DB::transaction(function () use ($data): User {
            $persona = Persona::query()->whereKey($data['id_persona'])->firstOrFail();
            abort_unless(DB::table('Docente')->where('id_persona', $persona->id_persona)->exists(), 422,
                'La persona debe estar registrada como docente para crear una cuenta institucional.');
            $user = User::query()->create([
                'id_persona' => $persona->id_persona,
                'id_rol' => $data['id_rol'],
                'nombre_usuario' => $data['nombre_usuario'],
                'correo_acceso' => $data['correo_acceso'],
                'password_hash' => Hash::make($data['password']),
                'estado' => 'Habilitado',
            ]);

            return $user->load(['persona', 'rol']);
        });

        return UserResource::make($user)->response()->setStatusCode(201);
    }

    public function decidirCuentaPostulante(Request $request, int $id)
    {
        Gate::authorize('privilege', ['Usuarios', 'Validar']);
        $data = $request->validate(['decision' => ['required', 'in:Habilitado,Descartado']]);
        $user = User::query()->whereHas('rol', fn ($query) => $query->where('nombre', 'Postulante'))
            ->findOrFail($id);

        abort_unless($user->estado === 'Pendiente', 409, 'La cuenta ya no está pendiente.');
        $user->forceFill(['estado' => $data['decision']])->save();

        return UserResource::make($user->load(['persona', 'rol']));
    }

    public function personasDocentesDisponibles(Request $request)
    {
        Gate::authorize('privilege', ['Usuarios', 'Registrar']);

        $personas = Persona::query()->whereHas('docente')
            ->whereDoesntHave('usuario')
            ->where('id_persona', '<>', $request->user()->id_persona)
            ->orderBy('apellidos')->orderBy('nombres')
            ->get(['id_persona', 'numero_documento', 'nombres', 'apellidos', 'correo']);

        return response()->json(['data' => $personas]);
    }

    public function listarDocentes(Request $request)
    {
        abort_unless(
            Gate::forUser($request->user())->allows('privilege', ['Usuarios', 'Listar'])
                || Gate::forUser($request->user())->allows('privilege', ['Usuarios', 'Registrar']),
            403,
        );

        $docentes = Docente::query()->with(['persona.usuario'])->orderBy('id_persona')->paginate(20);

        return response()->json($docentes->through(fn (Docente $docente): array => [
            'id_persona' => $docente->id_persona,
            'numero_documento' => $docente->persona?->numero_documento,
            'nombres' => $docente->persona?->nombres,
            'apellidos' => $docente->persona?->apellidos,
            'correo' => $docente->persona?->correo,
            'telefono' => $docente->persona?->telefono,
            'tiene_cuenta' => $docente->persona?->usuario !== null,
        ]));
    }

    public function registrarDocente(GuardarDocenteRequest $request)
    {
        $docente = DB::transaction(function () use ($request): Docente {
            $persona = Persona::query()->create($request->validated());

            return Docente::query()->create(['id_persona' => $persona->id_persona])->load('persona');
        });

        return response()->json(['data' => [
            'id_persona' => $docente->id_persona,
            'numero_documento' => $docente->persona->numero_documento,
            'nombres' => $docente->persona->nombres,
            'apellidos' => $docente->persona->apellidos,
            'correo' => $docente->persona->correo,
            'telefono' => $docente->persona->telefono,
            'tiene_cuenta' => false,
        ]], 201);
    }

    public function consultarDocente(Request $request, int $persona)
    {
        abort_unless(
            Gate::forUser($request->user())->allows('privilege', ['Usuarios', 'Consultar'])
                || Gate::forUser($request->user())->allows('privilege', ['Usuarios', 'Editar']),
            403,
        );

        $docente = Docente::query()->with(['persona.usuario'])->findOrFail($persona);

        return response()->json(['data' => [
            'id_persona' => $docente->id_persona,
            'numero_documento' => $docente->persona?->numero_documento,
            'nombres' => $docente->persona?->nombres,
            'apellidos' => $docente->persona?->apellidos,
            'correo' => $docente->persona?->correo,
            'telefono' => $docente->persona?->telefono,
            'tiene_cuenta' => $docente->persona?->usuario !== null,
        ]]);
    }

    public function editarDocente(GuardarDocenteRequest $request, int $persona)
    {
        $docente = Docente::query()->with('persona')->findOrFail($persona);
        $docente->persona->update($request->validated());

        return response()->json(['data' => [
            'id_persona' => $docente->id_persona,
            'numero_documento' => $docente->persona->numero_documento,
            'nombres' => $docente->persona->nombres,
            'apellidos' => $docente->persona->apellidos,
            'correo' => $docente->persona->correo,
            'telefono' => $docente->persona->telefono,
            'tiene_cuenta' => DB::table('Usuario')->where('id_persona', $docente->id_persona)->exists(),
        ]]);
    }

    public function listarRoles()
    {
        Gate::authorize('privilege', ['Usuarios', 'Registrar']);

        return response()->json(['data' => Rol::query()->orderBy('nombre')->get(['id_rol', 'nombre'])]);
    }
}
