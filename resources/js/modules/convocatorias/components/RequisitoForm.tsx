import { zodResolver } from '@hookform/resolvers/zod';
import { useEffect } from 'react';
import { useForm, type FieldPath } from 'react-hook-form';
import { ApiError } from '../../../services/api';
import {
  esquemaRequisitoConvocatoria,
  type ValoresRequisitoConvocatoria,
} from '../esquemasRequisitos';
import type { RequisitoCatalogo, RequisitoConvocatoria } from '../types';

type ModoFormulario = 'create' | 'view' | 'edit';

interface RequisitoFormProps {
  modo: ModoFormulario;
  requisito?: RequisitoConvocatoria | null;
  catalogo?: RequisitoCatalogo[];
  puedeEditar?: boolean;
  onSubmit?: (valores: ValoresRequisitoConvocatoria) => Promise<void>;
}

const valoresDeRequisito = (
  requisito?: RequisitoConvocatoria | null,
): ValoresRequisitoConvocatoria => ({
  id_requisito: requisito?.id_requisito ?? 0,
  nombre: requisito?.nombre ?? '',
  descripcion: requisito?.descripcion ?? '',
  tipo_aplicacion:
    requisito?.tipo_aplicacion ?? ('' as ValoresRequisitoConvocatoria['tipo_aplicacion']),
  tipo_acreditacion: requisito?.tipo_acreditacion ?? '',
});

const RequisitoForm = ({
  modo,
  requisito,
  catalogo = [],
  puedeEditar = false,
  onSubmit,
}: RequisitoFormProps) => {
  const soloLectura = modo === 'view' || (modo === 'edit' && !puedeEditar);
  const {
    register,
    handleSubmit,
    reset,
    setError,
    setValue,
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
          ? 'Asociar requisito existente'
          : `${modo === 'view' ? 'Requisito' : 'Editar requisito'}${requisito?.nombre ? `: ${requisito.nombre}` : ''}`}
      </h2>

      {modo === 'create' && (
        <label className="field-label">
          Requisito del catálogo
          <select
            className="field-input"
            {...register('id_requisito', {
              valueAsNumber: true,
              onChange: (evento) => {
                const seleccionado = catalogo.find(
                  (opcion) => opcion.id_requisito === Number(evento.target.value),
                );
                if (!seleccionado) return;
                setValue('nombre', seleccionado.nombre ?? '');
                setValue('descripcion', seleccionado.descripcion ?? '');
                if (seleccionado.tipo_aplicacion) {
                  setValue('tipo_aplicacion', seleccionado.tipo_aplicacion);
                }
                setValue('tipo_acreditacion', seleccionado.tipo_acreditacion ?? '');
              },
            })}
          >
            <option value="0">Seleccione un requisito existente</option>
            {catalogo.map((opcion) => (
              <option key={opcion.id_requisito} value={opcion.id_requisito}>
                {opcion.nombre}
              </option>
            ))}
          </select>
          {errors.id_requisito && (
            <span className="field-error">{errors.id_requisito.message}</span>
          )}
          {catalogo.length === 0 && (
            <span className="text-sm text-secondary">
              No hay requisitos disponibles en el catálogo para esta convocatoria.
            </span>
          )}
        </label>
      )}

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
        <button
          className="primary-button justify-self-start"
          disabled={isSubmitting || (modo === 'create' && catalogo.length === 0)}
          type="submit"
        >
          {isSubmitting ? 'Guardando…' : modo === 'edit' ? 'Guardar cambios' : 'Asociar requisito'}
        </button>
      )}
    </form>
  );
};

export { RequisitoForm };
