import { zodResolver } from '@hookform/resolvers/zod';
import { useState } from 'react';
import { useForm, type FieldPath } from 'react-hook-form';
import { Link } from 'react-router-dom';
import { registrationSchema, type RegistrationFormValues } from '../features/auth';
import { ApiError } from '../services/api';
import { registerApplicant } from '../services/auth';

const fields: Array<{
  name: Exclude<keyof RegistrationFormValues, 'password' | 'password_confirmation'>;
  label: string;
  type?: string;
  autocomplete: string;
}> = [
  { name: 'numero_documento', label: 'Número de documento', autocomplete: 'off' },
  { name: 'nombres', label: 'Nombres', autocomplete: 'given-name' },
  { name: 'apellidos', label: 'Apellidos', autocomplete: 'family-name' },
  { name: 'correo', label: 'Correo electrónico', type: 'email', autocomplete: 'email' },
  { name: 'telefono', label: 'Teléfono', type: 'tel', autocomplete: 'tel' },
  { name: 'nombre_usuario', label: 'Nombre de usuario', autocomplete: 'username' },
];

const RegisterPage = () => {
  const [formMessage, setFormMessage] = useState<string | null>(null);
  const [submitted, setSubmitted] = useState(false);
  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<RegistrationFormValues>({ resolver: zodResolver(registrationSchema) });

  async function onSubmit(values: RegistrationFormValues): Promise<void> {
    setFormMessage(null);

    try {
      const response = await registerApplicant(values);
      setFormMessage(response.message);
      setSubmitted(true);
    } catch (error: unknown) {
      if (error instanceof ApiError && error.validationErrors) {
        for (const [field, messages] of Object.entries(error.validationErrors)) {
          setError(field as FieldPath<RegistrationFormValues>, { message: messages[0] });
        }

        return;
      }

      setFormMessage(
        error instanceof Error ? error.message : 'No fue posible enviar la solicitud.',
      );
    }
  }

  if (submitted) {
    return (
      <main className="flex min-h-screen items-center justify-center bg-slate-100 px-4 py-12 dark:bg-slate-950">
        <section className="w-full max-w-lg rounded-3xl bg-white p-8 shadow-xl shadow-slate-900/5 dark:bg-slate-900">
          <h1 className="text-2xl font-semibold text-slate-950 dark:text-white">
            Solicitud enviada
          </h1>
          <p className="mt-3 text-sm leading-6 text-slate-600 dark:text-slate-300" role="status">
            {formMessage}
          </p>
          <p className="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">
            La cuenta no queda habilitada automáticamente.
          </p>
          <Link className="primary-button mt-6" to="/login">
            Ir a iniciar sesión
          </Link>
        </section>
      </main>
    );
  }

  return (
    <main className="min-h-screen bg-slate-100 px-4 py-10 dark:bg-slate-950">
      <section className="mx-auto w-full max-w-2xl rounded-3xl bg-white p-7 shadow-xl shadow-slate-900/5 dark:bg-slate-900 sm:p-9">
        <Link
          className="text-sm font-medium text-blue-700 hover:underline dark:text-blue-300"
          to="/"
        >
          ← Inicio
        </Link>
        <h1 className="mt-6 text-2xl font-semibold text-slate-950 dark:text-white">
          Solicitar cuenta de postulante
        </h1>
        <p className="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">
          Complete sus datos. La cuenta quedará pendiente de validación y no podrá iniciar sesión
          hasta ser habilitada.
        </p>

        <form
          className="mt-7 grid gap-5 sm:grid-cols-2"
          onSubmit={handleSubmit(onSubmit)}
          noValidate
        >
          {fields.map((field) => (
            <div key={field.name}>
              <label className="field-label" htmlFor={field.name}>
                {field.label}
              </label>
              <input
                autoComplete={field.autocomplete}
                className="field-input"
                id={field.name}
                type={field.type ?? 'text'}
                {...register(field.name)}
              />
              {errors[field.name] && <p className="field-error">{errors[field.name]?.message}</p>}
            </div>
          ))}

          <div>
            <label className="field-label" htmlFor="password">
              Contraseña
            </label>
            <input
              autoComplete="new-password"
              className="field-input"
              id="password"
              type="password"
              {...register('password')}
            />
            {errors.password && <p className="field-error">{errors.password.message}</p>}
          </div>

          <div>
            <label className="field-label" htmlFor="password_confirmation">
              Confirmar contraseña
            </label>
            <input
              autoComplete="new-password"
              className="field-input"
              id="password_confirmation"
              type="password"
              {...register('password_confirmation')}
            />
            {errors.password_confirmation && (
              <p className="field-error">{errors.password_confirmation.message}</p>
            )}
          </div>

          {formMessage && (
            <p
              className="rounded-xl bg-rose-50 p-3 text-sm text-rose-800 sm:col-span-2"
              role="alert"
            >
              {formMessage}
            </p>
          )}

          <div className="sm:col-span-2">
            <button
              className="primary-button w-full sm:w-auto"
              disabled={isSubmitting}
              type="submit"
            >
              {isSubmitting ? 'Enviando…' : 'Enviar solicitud'}
            </button>
          </div>
        </form>
      </section>
    </main>
  );
};

export { RegisterPage };
