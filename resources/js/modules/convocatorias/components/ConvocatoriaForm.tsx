import { zodResolver } from '@hookform/resolvers/zod';
import { useEffect } from 'react';
import { Link } from 'react-router-dom';
import { useForm, type FieldPath } from 'react-hook-form';
import { ApiError } from '../../../services/api';
import { esquemaConvocatoria, type ValoresConvocatoria } from '../esquemas';
import type { Convocatoria } from '../types';

type ModoFormulario = 'create' | 'view' | 'edit';

interface ConvocatoriaFormProps {
  modo: ModoFormulario;
  convocatoria?: Convocatoria | null;
  onSubmit?: (valores: ValoresConvocatoria) => Promise<void>;
  enviando?: boolean;
  puedeEditar?: boolean;
}

const camposFecha = [
  ['fecha_apertura', 'Apertura de postulaciones'],
  ['fecha_cierre', 'Cierre de postulaciones'],
  ['fecha_inicio_evaluacion', 'Inicio de evaluación'],
  ['fecha_publicacion_resultados', 'Publicación de resultados'],
  ['fecha_finalizacion', 'Finalización'],
] as const;

const valoresDeConvocatoria = (convocatoria?: Convocatoria | null): ValoresConvocatoria => ({
  numero:
    convocatoria?.numero === null || convocatoria?.numero === undefined
      ? ''
      : String(convocatoria.numero),
  gestion:
    convocatoria?.gestion === null || convocatoria?.gestion === undefined
      ? ''
      : String(convocatoria.gestion),
  fecha_apertura: convocatoria?.fecha_apertura ?? '',
  fecha_cierre: convocatoria?.fecha_cierre ?? '',
  fecha_inicio_evaluacion: convocatoria?.fecha_inicio_evaluacion ?? '',
  fecha_publicacion_resultados: convocatoria?.fecha_publicacion_resultados ?? '',
  fecha_finalizacion: convocatoria?.fecha_finalizacion ?? '',
  max_postulaciones: convocatoria?.max_postulaciones ? String(convocatoria.max_postulaciones) : '4',
});

const ConvocatoriaForm = ({
  modo,
  convocatoria,
  onSubmit,
  enviando = false,
  puedeEditar = false,
}: ConvocatoriaFormProps) => {
  const soloLectura = modo === 'view' || (modo === 'edit' && !puedeEditar);
  const {
    register,
    handleSubmit,
    reset,
    setError,
    formState: { errors },
  } = useForm<ValoresConvocatoria>({
    resolver: zodResolver(esquemaConvocatoria),
    defaultValues: valoresDeConvocatoria(convocatoria),
  });

  useEffect(() => {
    reset(valoresDeConvocatoria(convocatoria));
  }, [convocatoria, reset]);

  return (
    <form
      className="mt-6 grid gap-4 sm:grid-cols-2"
      onSubmit={handleSubmit(async (valores) => {
        try {
          await onSubmit?.(valores);
        } catch (error: unknown) {
          if (error instanceof ApiError && error.validationErrors) {
            Object.entries(error.validationErrors).forEach(([campo, mensajes]) => {
              setError(campo as FieldPath<ValoresConvocatoria>, { message: mensajes[0] });
            });
            return;
          }
          throw error;
        }
      })}
    >
      <h2 className="sm:col-span-2 text-lg font-semibold">
        {modo === 'create'
          ? 'Registrar convocatoria'
          : `Convocatoria ${convocatoria?.numero ?? ''}/${convocatoria?.gestion ?? ''}`}
      </h2>
      <label className="field-label">
        Número
        <input
          className="field-input"
          disabled={soloLectura}
          type="number"
          {...register('numero')}
        />
        {errors.numero && <span className="field-error">{errors.numero.message}</span>}
      </label>
      <label className="field-label">
        Gestión
        <input
          className="field-input"
          disabled={soloLectura}
          type="number"
          {...register('gestion')}
        />
        {errors.gestion && <span className="field-error">{errors.gestion.message}</span>}
      </label>
      {camposFecha.map(([campo, etiqueta]) => (
        <label className="field-label" key={campo}>
          {etiqueta}
          <input
            className="field-input"
            disabled={
              soloLectura ||
              (modo === 'edit' &&
                (campo === 'fecha_publicacion_resultados' || campo === 'fecha_finalizacion'))
            }
            type="datetime-local"
            {...register(campo)}
          />
          {errors[campo] && <span className="field-error">Fecha no válida.</span>}
        </label>
      ))}
      <label className="field-label">
        Máximo de postulaciones
        <input
          className="field-input"
          disabled={soloLectura}
          min="1"
          type="number"
          {...register('max_postulaciones')}
        />
        {errors.max_postulaciones && (
          <span className="field-error">{errors.max_postulaciones.message}</span>
        )}
      </label>
      {(modo === 'create' || (modo === 'edit' && puedeEditar)) && (
        <div className="flex gap-3 sm:col-span-2">
          <button className="primary-button" disabled={enviando} type="submit">
            {enviando ? 'Guardando…' : modo === 'edit' ? 'Guardar cambios' : 'Guardar convocatoria'}
          </button>
          {modo === 'edit' && (
            <Link className="secondary-button" to="/convocatorias">
              Cancelar
            </Link>
          )}
        </div>
      )}
    </form>
  );
};

export { ConvocatoriaForm };
