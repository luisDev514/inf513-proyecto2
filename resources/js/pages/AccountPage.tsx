import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import type { AuthUser } from '../features/auth';
import { ApiError } from '../services/api';
import { getCurrentUser, logout } from '../services/auth';

const AccountPage = () => {
  const navigate = useNavigate();
  const [user, setUser] = useState<AuthUser | null>(null);
  const [message, setMessage] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [loggingOut, setLoggingOut] = useState(false);

  useEffect(() => {
    const controller = new AbortController();

    getCurrentUser(controller.signal)
      .then(setUser)
      .catch((error: unknown) => {
        if (controller.signal.aborted) {
          return;
        }

        if (error instanceof ApiError && error.status === 401) {
          navigate('/login', { replace: true });

          return;
        }

        setMessage(error instanceof Error ? error.message : 'No fue posible cargar su cuenta.');
      })
      .finally(() => {
        if (!controller.signal.aborted) {
          setLoading(false);
        }
      });

    return () => controller.abort();
  }, [navigate]);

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
