import { useCallback, useEffect, useState } from 'react';
import { zodResolver } from '@hookform/resolvers/zod';
import { useForm } from 'react-hook-form';
import { ApiError, apiClient } from '../services/api';
import { ApiEndpoints, endpointConParametros } from '../services/apiEndpoints';
import { esquemaUsuarioInstitucional, type ValoresUsuarioInstitucional } from '../features/auth';

interface UsuarioGestionado {
  id: string;
  nombre_usuario: string;
  correo_acceso: string;
  estado: string;
  persona: { nombres: string | null; apellidos: string | null; correo: string | null };
  rol: string | null;
}

interface PersonaDisponible {
  id_persona: number;
  numero_documento: string;
  nombres: string;
  apellidos: string;
}
interface RolDisponible {
  id_rol: number;
  nombre: string;
}
interface PermisosUsuarios {
  listar: boolean;
  consultar: boolean;
  registrar: boolean;
  validar: boolean;
}

const PaginaUsuarios = () => {
  const [users, setUsers] = useState<UsuarioGestionado[]>([]);
  const [message, setMessage] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [personas, setPersonas] = useState<PersonaDisponible[]>([]);
  const [roles, setRoles] = useState<RolDisponible[]>([]);
  const [detalle, setDetalle] = useState<UsuarioGestionado | null>(null);
  const [pagina, setPagina] = useState(1);
  const [permisos, setPermisos] = useState<PermisosUsuarios | null>(null);
  const [haySiguiente, setHaySiguiente] = useState(false);
  const {
    register,
    handleSubmit,
    reset,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<ValoresUsuarioInstitucional>({ resolver: zodResolver(esquemaUsuarioInstitucional) });

  const cargarUsuarios = useCallback(async (): Promise<void> => {
    setLoading(true);
    try {
      const { data } = await apiClient.get<{
        data: UsuarioGestionado[];
        meta?: { current_page: number; last_page: number };
      }>(ApiEndpoints.USUARIOS, { params: { page: pagina } });
      setUsers(data.data);
      setHaySiguiente((data.meta?.current_page ?? pagina) < (data.meta?.last_page ?? pagina));
      setMessage(null);
    } catch (error: unknown) {
      setMessage(error instanceof Error ? error.message : 'No fue posible cargar los usuarios.');
    } finally {
      setLoading(false);
    }
  }, [pagina]);

  const cargarFormulario = useCallback(async (): Promise<void> => {
    try {
      const permisosRespuesta = await apiClient.get<{ data: PermisosUsuarios }>(
        ApiEndpoints.USUARIOS_PERMISOS,
      );
      setPermisos(permisosRespuesta.data.data);
      if (!permisosRespuesta.data.data.registrar) return;
      const [p, r] = await Promise.all([
        apiClient.get<{ data: PersonaDisponible[] }>(ApiEndpoints.USUARIOS_PERSONAS_DISPONIBLES),
        apiClient.get<{ data: RolDisponible[] }>(ApiEndpoints.USUARIOS_ROLES_DISPONIBLES),
      ]);
      setPersonas(p.data.data);
      setRoles(r.data.data);
    } catch (error: unknown) {
      setMessage(error instanceof Error ? error.message : 'No fue posible cargar opciones.');
    }
  }, []);

  async function registrar(values: ValoresUsuarioInstitucional): Promise<void> {
    try {
      await apiClient.post(ApiEndpoints.USUARIOS_INSTITUCIONALES, {
        ...values,
        id_persona: Number(values.id_persona),
        id_rol: Number(values.id_rol),
      });
      reset();
      setMessage('La cuenta institucional fue registrada.');
      await cargarUsuarios();
    } catch (error: unknown) {
      if (error instanceof ApiError && error.validationErrors) {
        Object.entries(error.validationErrors).forEach(([field, messages]) =>
          setError(field as keyof ValoresUsuarioInstitucional, { message: messages[0] }),
        );
      } else
        setMessage(error instanceof Error ? error.message : 'No fue posible registrar la cuenta.');
    }
  }

  async function consultar(id: string): Promise<void> {
    try {
      const { data } = await apiClient.get<{ data: UsuarioGestionado }>(
        endpointConParametros(ApiEndpoints.USUARIO, { id }),
      );
      setDetalle(data.data);
    } catch (error: unknown) {
      setMessage(error instanceof Error ? error.message : 'No fue posible consultar el usuario.');
    }
  }

  async function decidir(id: string, decision: 'Habilitado' | 'Descartado'): Promise<void> {
    try {
      if (!window.confirm(`¿Confirma ${decision.toLowerCase()} esta cuenta?`)) return;
      await apiClient.patch(
        endpointConParametros(ApiEndpoints.USUARIO_DECISION_POSTULANTE, { id }),
        { decision },
      );
      await cargarUsuarios();
    } catch (error: unknown) {
      setMessage(
        error instanceof ApiError ? error.message : 'No fue posible actualizar la cuenta.',
      );
    }
  }

  useEffect(() => {
    void cargarUsuarios();
    void cargarFormulario();
  }, [cargarUsuarios, cargarFormulario]);

  return (
    <main className="min-h-screen bg-slate-100 px-4 py-10 dark:bg-slate-950">
      <section className="mx-auto max-w-5xl rounded-3xl bg-white p-7 shadow-xl dark:bg-slate-900">
        <h1 className="text-2xl font-semibold text-slate-950 dark:text-white">
          Gestión de usuarios
        </h1>
        {message && (
          <p className="mt-4 text-sm text-rose-700" role="alert">
            {message}
          </p>
        )}
        {permisos?.registrar && (
          <form className="mt-6 grid gap-3 sm:grid-cols-2" onSubmit={handleSubmit(registrar)}>
            <h2 className="sm:col-span-2 text-lg font-semibold">Registrar cuenta institucional</h2>
            <select className="field-input" {...register('id_persona')}>
              <option value="">Seleccione persona docente</option>
              {personas.map((p) => (
                <option key={p.id_persona} value={p.id_persona}>
                  {p.nombres} {p.apellidos} · {p.numero_documento}
                </option>
              ))}
            </select>
            <select className="field-input" {...register('id_rol')}>
              <option value="">Seleccione rol</option>
              {roles.map((r) => (
                <option key={r.id_rol} value={r.id_rol}>
                  {r.nombre}
                </option>
              ))}
            </select>
            <input
              className="field-input"
              placeholder="Nombre de usuario"
              {...register('nombre_usuario')}
            />
            <input
              className="field-input"
              type="email"
              placeholder="Correo de acceso"
              {...register('correo_acceso')}
            />
            <input
              className="field-input"
              type="password"
              placeholder="Contraseña inicial"
              {...register('password')}
            />
            <button className="primary-button" disabled={isSubmitting}>
              Registrar cuenta
            </button>
            {Object.values(errors).map((error, index) => (
              <p className="field-error" key={index}>
                {error?.message}
              </p>
            ))}
          </form>
        )}
        {detalle && (
          <aside className="mt-5 rounded-xl bg-slate-100 p-4 dark:bg-slate-800" aria-live="polite">
            Detalle: {detalle.persona.nombres} {detalle.persona.apellidos} · {detalle.correo_acceso}{' '}
            · {detalle.estado}
          </aside>
        )}
        {loading ? (
          <p className="mt-6">Cargando usuarios…</p>
        ) : (
          <div className="mt-6 overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr>
                  <th className="p-3">Persona</th>
                  <th className="p-3">Usuario</th>
                  <th className="p-3">Rol</th>
                  <th className="p-3">Estado</th>
                  <th className="p-3">Acciones</th>
                </tr>
              </thead>
              <tbody>
                {users.map((user) => (
                  <tr className="border-t border-slate-200 dark:border-slate-700" key={user.id}>
                    <td className="p-3">
                      {user.persona.nombres} {user.persona.apellidos}
                      {permisos?.consultar && (
                        <button
                          className="ml-2 text-blue-700 underline"
                          onClick={() => void consultar(user.id)}
                        >
                          Detalle
                        </button>
                      )}
                    </td>
                    <td className="p-3">{user.nombre_usuario}</td>
                    <td className="p-3">{user.rol}</td>
                    <td className="p-3">{user.estado}</td>
                    <td className="space-x-2 p-3">
                      {permisos?.validar &&
                        user.rol === 'Postulante' &&
                        user.estado === 'Pendiente' && (
                          <>
                            <button
                              className="primary-button"
                              onClick={() => void decidir(user.id, 'Habilitado')}
                            >
                              Habilitar
                            </button>
                            <button
                              className="rounded-xl border border-slate-300 px-4 py-2"
                              onClick={() => void decidir(user.id, 'Descartado')}
                            >
                              Descartar
                            </button>
                          </>
                        )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
            <div className="mt-4 flex gap-3">
              <button
                className="primary-button"
                disabled={pagina <= 1}
                onClick={() => setPagina(pagina - 1)}
              >
                Anterior
              </button>
              <span>Página {pagina}</span>
              <button
                className="primary-button"
                disabled={!haySiguiente}
                onClick={() => setPagina(pagina + 1)}
              >
                Siguiente
              </button>
            </div>
          </div>
        )}
      </section>
    </main>
  );
};

export { PaginaUsuarios };
