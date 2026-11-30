import { zodResolver } from '@hookform/resolvers/zod';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { restablecerContrasenaSchema, type RestablecerContrasenaValues } from '../features/auth';
import { restablecerContrasena } from '../services/auth';

const RestablecerContrasenaPage = () => {
  const [params] = useSearchParams();
  const navigate = useNavigate();
  const [error, setError] = useState('');
  const { register, handleSubmit, formState: { errors, isSubmitting } } = useForm<RestablecerContrasenaValues>({ resolver: zodResolver(restablecerContrasenaSchema) });
  const submit = async (values: RestablecerContrasenaValues): Promise<void> => {
    setError('');
    try {
      await restablecerContrasena({ ...values, correo_acceso: params.get('email') ?? '', token: params.get('token') ?? '' });
      navigate('/login', { replace: true, state: { mensaje: 'La contraseña se restableció. Inicie sesión con la nueva contraseña.' } });
    } catch (cause: unknown) { setError(cause instanceof Error ? cause.message : 'El enlace no es válido o expiró.'); }
  };
  const linkValido = Boolean(params.get('email') && params.get('token'));
  return <main className="flex min-h-screen items-center justify-center bg-slate-100 px-4 py-12 dark:bg-slate-950"><section className="w-full max-w-md rounded-3xl bg-white p-7 shadow-xl dark:bg-slate-900 sm:p-9">
    <Link className="text-link" to="/login">Volver al inicio de sesión</Link><h1 className="mt-6 text-2xl font-semibold">Establecer nueva contraseña</h1>
    {!linkValido ? <p className="mt-5 feedback-error" role="alert">El enlace no es válido o está incompleto.</p> : <form className="mt-6 space-y-5" noValidate onSubmit={handleSubmit(submit)}>
      <div><label className="field-label" htmlFor="password">Nueva contraseña</label><input autoComplete="new-password" className="field-input" id="password" type="password" {...register('password')}/>{errors.password && <p className="field-error">{errors.password.message}</p>}</div>
      <div><label className="field-label" htmlFor="password_confirmation">Confirmar contraseña</label><input autoComplete="new-password" className="field-input" id="password_confirmation" type="password" {...register('password_confirmation')}/>{errors.password_confirmation && <p className="field-error">{errors.password_confirmation.message}</p>}</div>
      {error && <p className="feedback-error" role="alert">{error}</p>}
      <button className="primary-button w-full" disabled={isSubmitting} type="submit">{isSubmitting ? 'Guardando…' : 'Restablecer contraseña'}</button>
    </form>}
  </section></main>;
};

export { RestablecerContrasenaPage };
