import { zodResolver } from '@hookform/resolvers/zod';
import { useEffect } from 'react';
import { useForm, type FieldPath } from 'react-hook-form';
import { ApiError } from '../../../services/api';
import { esquemaCarrera, type ValoresCarrera } from '../esquemas';

type ModoFormulario = 'create' | 'view' | 'edit';

interface CarreraFormProps {
  modo: ModoFormulario;
  codigoInicial?: string | null;
  nombreInicial?: string;
  onSubmit?: (valores: ValoresCarrera) => Promise<void>;
  onCancel?: () => void;
}

const CarreraForm = ({
  modo,
  codigoInicial = '',
  nombreInicial = '',
  onSubmit,
  onCancel,
}: CarreraFormProps) => {
  const soloLectura = modo === 'view';
  const {
    register,
    handleSubmit,
    reset,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<ValoresCarrera>({
    resolver: zodResolver(esquemaCarrera),
    defaultValues: { codigo: codigoInicial ?? '', nombre: nombreInicial },
  });

  useEffect(() => {
    reset({ codigo: codigoInicial ?? '', nombre: nombreInicial });
  }, [codigoInicial, nombreInicial, reset]);

  return (
    <form
      className="mt-6 grid gap-4 sm:grid-cols-2"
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
      <label className="field-label">
        Código de carrera (opcional)
        <input
          className="field-input"
          disabled={soloLectura}
          maxLength={30}
          placeholder="Ej. INF"
          {...register('codigo')}
        />
        {errors.codigo && <span className="field-error">{errors.codigo.message}</span>}
      </label>
      <label className="field-label">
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
        <div className="flex items-end gap-2 sm:col-span-2">
          <button className="primary-button" disabled={isSubmitting} type="submit">
            {isSubmitting ? 'Guardando…' : modo === 'edit' ? 'Guardar cambios' : 'Registrar'}
          </button>
          {modo === 'edit' && onCancel && (
            <button className="secondary-button" onClick={onCancel} type="button">
              Cancelar
            </button>
          )}
        </div>
      )}
    </form>
  );
};

export { CarreraForm };
