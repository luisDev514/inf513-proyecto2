import { zodResolver } from '@hookform/resolvers/zod';
import { useState } from 'react';
import { useForm, type FieldPath } from 'react-hook-form';
import { Link, useNavigate } from 'react-router-dom';
import { loginSchema, type LoginFormValues } from '../features/auth';
import { ApiError } from '../services/api';
import { login } from '../services/auth';

const LoginPage = () => {
  const navigate = useNavigate();
  const [formMessage, setFormMessage] = useState<string | null>(null);
  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<LoginFormValues>({ resolver: zodResolver(loginSchema) });

  async function onSubmit(values: LoginFormValues): Promise<void> {
    setFormMessage(null);

    try {
      await login(values);
      navigate('/cuenta', { replace: true });
    } catch (error: unknown) {
      if (error instanceof ApiError && error.validationErrors) {
        for (const [field, messages] of Object.entries(error.validationErrors)) {
          setError(field as FieldPath<LoginFormValues>, { message: messages[0] });
        }

        return;
      }

      setFormMessage(error instanceof Error ? error.message : 'No fue posible iniciar sesión.');
    }
  }

  return (
    <main className="flex min-h-screen items-center justify-center bg-slate-100 px-4 py-12 dark:bg-slate-950">
      <section className="w-full max-w-md rounded-3xl bg-white p-7 shadow-xl shadow-slate-900/5 dark:bg-slate-900 sm:p-9">
        <Link
          className="text-sm font-medium text-blue-700 hover:underline dark:text-blue-300"
          to="/"
        >
          ← Inicio
        </Link>
        <h1 className="mt-6 text-2xl font-semibold text-slate-950 dark:text-white">
          Iniciar sesión
        </h1>
        <p className="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">
          Use el nombre de usuario y la contraseña de su cuenta habilitada.
        </p>

        <form className="mt-7 space-y-5" onSubmit={handleSubmit(onSubmit)} noValidate>
          <div>
            <label className="field-label" htmlFor="nombre_usuario">
              Nombre de usuario
            </label>
            <input
              autoComplete="username"
              className="field-input"
              id="nombre_usuario"
              {...register('nombre_usuario')}
            />
            {errors.nombre_usuario && (
              <p className="field-error">{errors.nombre_usuario.message}</p>
            )}
          </div>

          <div>
            <label className="field-label" htmlFor="password">
              Contraseña
            </label>
            <input
              autoComplete="current-password"
              className="field-input"
              id="password"
              type="password"
              {...register('password')}
            />
            {errors.password && <p className="field-error">{errors.password.message}</p>}
          </div>

          {formMessage && (
            <p className="rounded-xl bg-rose-50 p-3 text-sm text-rose-800" role="alert">
              {formMessage}
            </p>
          )}

          <button className="primary-button w-full" disabled={isSubmitting} type="submit">
            {isSubmitting ? 'Ingresando…' : 'Ingresar'}
          </button>
        </form>

        <p className="mt-6 text-sm text-slate-600 dark:text-slate-300">
          <Link className="font-medium text-blue-700 hover:underline dark:text-blue-300" to="/recuperar-contrasena">
            ¿Olvidó su contraseña?
          </Link>
        </p>
        <p className="mt-6 text-sm text-slate-600 dark:text-slate-300">
          ¿Aún no tiene cuenta?{' '}
          <Link
            className="font-medium text-blue-700 hover:underline dark:text-blue-300"
            to="/registro"
          >
            Solicite una cuenta de postulante
          </Link>
        </p>
      </section>
    </main>
  );
};

export { LoginPage };
