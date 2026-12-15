import { useEffect, useState } from 'react';
import { useNavigate, useOutletContext } from 'react-router-dom';
import type { AuthUser } from '../features/auth';
import { logout } from '../services/auth';

interface ContextoNavegacion {
  usuario: AuthUser | null;
  cargandoUsuario: boolean;
}

const AccountPage = () => {
  const navigate = useNavigate();
  const { usuario: user, cargandoUsuario: loading } = useOutletContext<ContextoNavegacion>();
  const [message, setMessage] = useState<string | null>(null);
  const [loggingOut, setLoggingOut] = useState(false);

  useEffect(() => {
    if (!loading && !user) navigate('/login', { replace: true });
  }, [loading, navigate, user]);

  async function handleLogout(): Promise<void> {
    setLoggingOut(true);
    setMessage(null);

    try {
      await logout();
      navigate('/login', { replace: true });
    } catch (error: unknown) {
      setMessage(error instanceof Error ? error.message : 'No fue posible cerrar la sesión.');
      setLoggingOut(false);
    }
  }

  if (loading) {
    return <main className="p-8 text-slate-600 dark:text-slate-300">Cargando cuenta…</main>;
  }

  return (
    <main className="flex min-h-screen items-center justify-center bg-slate-100 px-4 py-12 dark:bg-slate-950">
      <section className="w-full max-w-lg rounded-3xl bg-white p-8 shadow-xl shadow-slate-900/5 dark:bg-slate-900">
        <p className="text-sm font-semibold uppercase tracking-[0.18em] text-blue-700 dark:text-blue-300">
          Cuenta
        </p>
        <h1 className="mt-3 text-2xl font-semibold text-slate-950 dark:text-white">
          {user?.persona.nombres} {user?.persona.apellidos}
        </h1>
        <dl className="mt-6 space-y-3 text-sm text-slate-700 dark:text-slate-200">
          <div>
            <dt className="font-medium">Usuario</dt>
            <dd>{user?.nombre_usuario}</dd>
          </div>
          <div>
            <dt className="font-medium">Correo</dt>
            <dd>{user?.correo_acceso}</dd>
          </div>
          <div>
            <dt className="font-medium">Rol</dt>
            <dd>{user?.rol}</dd>
          </div>
        </dl>
        {message && (
          <p className="mt-5 text-sm text-rose-700" role="alert">
            {message}
          </p>
        )}
        <button
          className="primary-button mt-7"
          disabled={loggingOut}
          onClick={handleLogout}
          type="button"
        >
          {loggingOut ? 'Cerrando sesión…' : 'Cerrar sesión'}
        </button>
      </section>
    </main>
  );
};

export { AccountPage };
