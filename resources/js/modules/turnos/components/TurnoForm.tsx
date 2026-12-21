import { zodResolver } from '@hookform/resolvers/zod';
import { useEffect } from 'react';
import { useForm, type FieldPath } from 'react-hook-form';
import { ApiError } from '../../../services/api';
import { esquemaTurno, type ValoresTurno } from '../esquemas';
import type { AulaTurno, Turno } from '../types';

interface TurnoFormProps {
  modo: 'create' | 'view' | 'edit';
  turno?: Turno | null;
  aulas: AulaTurno[];
  puedeEditar?: boolean;
  onSubmit?: (valores: ValoresTurno) => Promise<void>;
}

const TurnoForm = ({ modo, turno, aulas, puedeEditar = false, onSubmit }: TurnoFormProps) => {
  const soloLectura = modo === 'view' || (modo === 'edit' && !puedeEditar);
  const {
    register,
    handleSubmit,
    reset,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<ValoresTurno>({
    resolver: zodResolver(esquemaTurno),
    defaultValues: {
      hora_inicio: turno?.hora_inicio ?? '',
      hora_fin: turno?.hora_fin ?? '',
      id_aula: turno ? String(turno.id_aula) : '',
    },
  });

  useEffect(() => {
    reset({
      hora_inicio: turno?.hora_inicio ?? '',
      hora_fin: turno?.hora_fin ?? '',
      id_aula: turno ? String(turno.id_aula) : '',
    });
  }, [reset, turno]);

  return (
    <form
      className="mt-6 grid gap-4 sm:grid-cols-2"
      onSubmit={handleSubmit(async (valores) => {
        try {
          await onSubmit?.(valores);
        } catch (error: unknown) {
          if (error instanceof ApiError && error.validationErrors) {
            Object.entries(error.validationErrors).forEach(([campo, mensajes]) => {
              setError(campo as FieldPath<ValoresTurno>, { message: mensajes[0] });
            });
          }
        }
      })}
    >
      <label className="field-label">
        Hora de inicio
        <input
          className="field-input"
          disabled={soloLectura}
          max="19:00"
          min="07:00"
          type="time"
          {...register('hora_inicio')}
        />
        {errors.hora_inicio && <span className="field-error">{errors.hora_inicio.message}</span>}
      </label>

      <label className="field-label">
        Hora de finalización
        <input
          className="field-input"
          disabled={soloLectura}
          max="23:00"
          min="11:00"
          type="time"
          {...register('hora_fin')}
        />
        {errors.hora_fin && <span className="field-error">{errors.hora_fin.message}</span>}
      </label>

      <label className="field-label sm:col-span-2">
        Aula
        <select className="field-input" disabled={soloLectura} {...register('id_aula')}>
          <option value="">Seleccione un aula</option>
          {aulas.map((aula) => (
            <option key={aula.id_aula} value={aula.id_aula}>
              {aula.nombre}
            </option>
          ))}
        </select>
        {errors.id_aula && <span className="field-error">{errors.id_aula.message}</span>}
        {aulas.length === 0 && (
          <span className="text-sm text-secondary">No hay aulas registradas en el catálogo.</span>
        )}
      </label>

      <p className="text-sm text-slate-600 dark:text-slate-300 sm:col-span-2">
        Cada turno dura cuatro horas y debe estar dentro del horario disponible de 07:00 a 23:00.
      </p>

      {(modo === 'create' || (modo === 'edit' && puedeEditar)) && (
        <button className="primary-button justify-self-start" disabled={isSubmitting} type="submit">
          {isSubmitting ? 'Guardando…' : modo === 'edit' ? 'Guardar cambios' : 'Registrar turno'}
        </button>
      )}
    </form>
  );
};

export { TurnoForm };
