import { zodResolver } from '@hookform/resolvers/zod';
import { useEffect } from 'react';
import { useForm, type FieldPath } from 'react-hook-form';
import { ApiError } from '../../../services/api';
import { esquemaCarrera, type ValoresCarrera } from '../esquemas';

type ModoFormulario = 'create' | 'view' | 'edit';

interface CarreraFormProps {
  modo: ModoFormulario;
  nombreInicial?: string;
  onSubmit?: (valores: ValoresCarrera) => Promise<void>;
  onCancel?: () => void;
}

const CarreraForm = ({ modo, nombreInicial = '', onSubmit, onCancel }: CarreraFormProps) => {
  const soloLectura = modo === 'view';
  const {
    register,
    handleSubmit,
    reset,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<ValoresCarrera>({
    resolver: zodResolver(esquemaCarrera),
    defaultValues: { nombre: nombreInicial },
  });

  useEffect(() => {
    reset({ nombre: nombreInicial });
  }, [nombreInicial, reset]);

  return (
    <form
      className="mt-6 flex flex-col gap-3 sm:flex-row"
      onSubmit={handleSubmit(async (valores) => {
        try {
          await onSubmit?.(valores);
        } catch (error: unknown) {
          if (error instanceof ApiError && error.validationErrors) {
            Object.entries(error.validationErrors).forEach(([campo, mensajes]) => {
              setError(campo as FieldPath<ValoresCarrera>, { message: mensajes[0] });
            });
          }
        }
      })}
    >
      <label className="field-label flex-1">
        Nombre de la carrera
        <input
          className="field-input"
          disabled={soloLectura}
          maxLength={120}
          {...register('nombre')}
        />
        {errors.nombre && <span className="field-error">{errors.nombre.message}</span>}
      </label>
      {!soloLectura && (
        <div className="flex items-end gap-2">
          <button className="primary-button" disabled={isSubmitting} type="submit">
            {isSubmitting ? 'Guardando…' : modo === 'edit' ? 'Guardar cambios' : 'Registrar'}
          </button>
          {modo === 'edit' && onCancel && (
            <button className="rounded-xl border px-4 py-2" onClick={onCancel} type="button">
              Cancelar
            </button>
          )}
        </div>
      )}
    </form>
  );
};

export { CarreraForm };
