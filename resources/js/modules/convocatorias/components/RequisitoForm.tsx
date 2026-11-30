import { zodResolver } from '@hookform/resolvers/zod';
import { useEffect } from 'react';
import { useForm, type FieldPath } from 'react-hook-form';
import { ApiError } from '../../../services/api';
import {
  esquemaRequisitoConvocatoria,
  type ValoresRequisitoConvocatoria,
} from '../esquemasRequisitos';
import type { RequisitoConvocatoria } from '../types';

type ModoFormulario = 'create' | 'view' | 'edit';

interface RequisitoFormProps {
  modo: ModoFormulario;
  requisito?: RequisitoConvocatoria | null;
  puedeEditar?: boolean;
  onSubmit?: (valores: ValoresRequisitoConvocatoria) => Promise<void>;
}

const valoresDeRequisito = (
  requisito?: RequisitoConvocatoria | null,
): ValoresRequisitoConvocatoria => ({
  nombre: requisito?.nombre ?? '',
  descripcion: requisito?.descripcion ?? '',
  tipo_aplicacion:
    requisito?.tipo_aplicacion ?? ('' as ValoresRequisitoConvocatoria['tipo_aplicacion']),
  tipo_acreditacion: requisito?.tipo_acreditacion ?? '',
});

const RequisitoForm = ({ modo, requisito, puedeEditar = false, onSubmit }: RequisitoFormProps) => {
  const soloLectura = modo === 'view' || (modo === 'edit' && !puedeEditar);
  const {
    register,
    handleSubmit,
    reset,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<ValoresRequisitoConvocatoria>({
    resolver: zodResolver(esquemaRequisitoConvocatoria),
    defaultValues: valoresDeRequisito(requisito),
  });

  useEffect(() => {
    reset(valoresDeRequisito(requisito));
  }, [requisito, reset]);

  return (
    <form
      className="mt-6 grid gap-4"
      onSubmit={handleSubmit(async (valores) => {
        try {
          await onSubmit?.(valores);
        } catch (error: unknown) {
          if (error instanceof ApiError && error.validationErrors) {
            Object.entries(error.validationErrors).forEach(([campo, mensajes]) => {
              setError(campo as FieldPath<ValoresRequisitoConvocatoria>, {
                message: mensajes[0],
              });
            });
          }
        }
      })}
    >
      <h2 className="text-lg font-semibold">
        {modo === 'create'
          ? 'Registrar requisito'
          : `${modo === 'view' ? 'Requisito' : 'Editar requisito'}${requisito?.nombre ? `: ${requisito.nombre}` : ''}`}
      </h2>

      <label className="field-label">
        Nombre
        <input
          className="field-input"
          disabled={soloLectura}
          maxLength={160}
          {...register('nombre')}
        />
        {errors.nombre && <span className="field-error">{errors.nombre.message}</span>}
      </label>

      <label className="field-label">
        Descripción
        <textarea
          className="field-input min-h-24"
          disabled={soloLectura}
          {...register('descripcion')}
        />
        {errors.descripcion && <span className="field-error">{errors.descripcion.message}</span>}
      </label>

      <label className="field-label">
        Tipo de aplicación
        <select className="field-input" disabled={soloLectura} {...register('tipo_aplicacion')}>
          <option value="">Seleccione el tipo de aplicación</option>
          <option value="General">General — aplica a todas las ofertas</option>
          <option value="Cátedra">Cátedra — aplica a ofertas de Cátedra</option>
          <option value="Sala de Cómputo">
            Sala de Cómputo — aplica a ofertas de Sala de Cómputo
          </option>
        </select>
        {errors.tipo_aplicacion && (
          <span className="field-error">{errors.tipo_aplicacion.message}</span>
        )}
      </label>

      <label className="field-label">
        Tipo de acreditación
        <input
          className="field-input"
          disabled={soloLectura}
          maxLength={40}
          {...register('tipo_acreditacion')}
        />
        {errors.tipo_acreditacion && (
          <span className="field-error">{errors.tipo_acreditacion.message}</span>
        )}
      </label>

      {(modo === 'create' || (modo === 'edit' && puedeEditar)) && (
        <button className="primary-button justify-self-start" disabled={isSubmitting} type="submit">
          {isSubmitting
            ? 'Guardando…'
            : modo === 'edit'
              ? 'Guardar cambios'
              : 'Registrar requisito'}
        </button>
      )}
    </form>
  );
};

export { RequisitoForm };
