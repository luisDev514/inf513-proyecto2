import { useEffect, useState } from 'react';
import { zodResolver } from '@hookform/resolvers/zod';
import { Controller, useForm } from 'react-hook-form';
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom';
import { z } from 'zod';
import {
  consultarExpediente,
  obtenerPermisosMisPostulaciones,
  subsanarRequisito,
} from '../services/postulacionesService';
import type { ExpedienteDigital } from '../types';

const schema = z.object({
  id_tipo_documento: z.string().min(1, 'Seleccione el tipo de documento.'),
  archivo: z
    .custom<File | undefined>()
    .pipe(
      z.custom<File>(
        (file) => typeof File !== 'undefined' && file instanceof File,
        'Seleccione un archivo.',
      ),
    )
    .refine((file) => file.size <= 10 * 1024 * 1024, 'El archivo supera 10 MB.')
    .refine(
      (file) => ['application/pdf', 'image/jpeg', 'image/png'].includes(file.type),
      'Use PDF, JPG o PNG.',
    ),
});
type FormData = z.infer<typeof schema>;
type FormInput = z.input<typeof schema>;

const SubsanarRequisitoPage = () => {
  const { idPostulacion, idVerificacion } = useParams();
  const [params] = useSearchParams();
  const navigate = useNavigate();
  const [expediente, setExpediente] = useState<ExpedienteDigital | null>(null);
  const [error, setError] = useState('');
  const {
    register,
    handleSubmit,
    control,
    formState: { errors, isSubmitting },
  } = useForm<FormInput, unknown, FormData>({ resolver: zodResolver(schema) });
  useEffect(() => {
    void Promise.all([
      obtenerPermisosMisPostulaciones(),
      consultarExpediente(Number(params.get('convocatoria'))),
    ])
      .then(([permissions, record]) => {
        if (!permissions.registrar) throw new Error('No tiene permiso para subsanar requisitos.');
        setExpediente(record);
      })
      .catch((cause: unknown) =>
        setError(cause instanceof Error ? cause.message : 'No se pudo cargar el formulario.'),
      );
  }, [params]);
  const requisito = expediente?.postulaciones
    .find((p) => p.id_postulacion === Number(idPostulacion))
    ?.requisitos.find((r) => r.id_verificacion === Number(idVerificacion));
  const submit = async (values: FormData) => {
    try {
      await subsanarRequisito(
        Number(idPostulacion),
        Number(idVerificacion),
        Number(values.id_tipo_documento),
        values.archivo,
      );
      navigate(`/mis-postulaciones/expediente/${params.get('convocatoria')}`, {
        state: { mensaje: 'Documento de subsanación cargado.' },
      });
    } catch (cause: unknown) {
      setError(cause instanceof Error ? cause.message : 'No fue posible cargar el documento.');
    }
  };
  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex items-center justify-between">
          <div>
            <h1 className="page-heading">Subsanar requisito</h1>
            <p className="page-description">{requisito?.nombre}</p>
          </div>
          <Link
            className="secondary-button"
            to={`/mis-postulaciones/expediente/${params.get('convocatoria')}`}
          >
            Cancelar
          </Link>
        </header>
        {requisito?.fecha_limite_subsanacion && (
          <p className="mt-4">
            Plazo hasta {new Date(requisito.fecha_limite_subsanacion).toLocaleString()}
          </p>
        )}
        {error && (
          <p className="feedback-error mt-3" role="alert">
            {error}
          </p>
        )}
        <form className="mt-5 space-y-4" onSubmit={handleSubmit(submit)}>
          <label className="field-label">
            Tipo documental del archivo
            <select className="field-input" {...register('id_tipo_documento')}>
              <option value="">Seleccione</option>
              {expediente?.tipos_documento.map((tipo) => (
                <option key={tipo.id_tipo_documento} value={tipo.id_tipo_documento}>
                  {tipo.nombre}
                </option>
              ))}
            </select>
          </label>
          {errors.id_tipo_documento && (
            <p className="feedback-error">{errors.id_tipo_documento.message}</p>
          )}
          <label className="field-label">
            Documento corregido
            <Controller
              control={control}
              name="archivo"
              render={({ field }) => (
                <input
                  accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                  className="field-input"
                  name={field.name}
                  onBlur={field.onBlur}
                  onChange={(event) =>
                    field.onChange(event.currentTarget.files?.item(0) ?? undefined)
                  }
                  ref={field.ref}
                  type="file"
                />
              )}
            />
          </label>
          {errors.archivo && <p className="feedback-error">{errors.archivo.message}</p>}
          <button
            className="primary-button"
            disabled={isSubmitting || !requisito || requisito.estado !== 'Observado'}
            type="submit"
          >
            Cargar subsanación
          </button>
        </form>
      </section>
    </main>
  );
};
export { SubsanarRequisitoPage };
