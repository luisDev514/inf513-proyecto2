import { zodResolver } from '@hookform/resolvers/zod';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { Link } from 'react-router-dom';
import { solicitarRecuperacionSchema, type SolicitarRecuperacionValues } from '../features/auth';
import { solicitarRecuperacion } from '../services/auth';

const SolicitarRecuperacionPage = () => {
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');
  const { register, handleSubmit, formState: { errors, isSubmitting } } = useForm<SolicitarRecuperacionValues>({ resolver: zodResolver(solicitarRecuperacionSchema) });
  const submit = async (values: SolicitarRecuperacionValues): Promise<void> => {
    setError('');
    try { setMessage(await solicitarRecuperacion(values)); } catch (cause: unknown) { setError(cause instanceof Error ? cause.message : 'No fue posible procesar la solicitud.'); }
  };
  return <main className="flex min-h-screen items-center justify-center bg-slate-100 px-4 py-12 dark:bg-slate-950"><section className="w-full max-w-md rounded-3xl bg-white p-7 shadow-xl dark:bg-slate-900 sm:p-9">
    <Link className="text-link" to="/login">Volver al inicio de sesión</Link><h1 className="mt-6 text-2xl font-semibold">Recuperar contraseña</h1>
    <p className="mt-2 text-sm text-secondary">Ingrese el correo de acceso de su cuenta.</p>
    <form className="mt-6 space-y-5" noValidate onSubmit={handleSubmit(submit)}>
      <div><label className="field-label" htmlFor="correo_acceso">Correo de acceso</label><input autoComplete="email" className="field-input" id="correo_acceso" type="email" {...register('correo_acceso')}/>{errors.correo_acceso && <p className="field-error">{errors.correo_acceso.message}</p>}</div>
      {message && <p className="feedback-success" role="status">{message}</p>}{error && <p className="feedback-error" role="alert">{error}</p>}
      <button className="primary-button w-full" disabled={isSubmitting} type="submit">{isSubmitting ? 'Enviando…' : 'Enviar instrucciones'}</button>
    </form>
  </section></main>;
};

export { SolicitarRecuperacionPage };
