import { zodResolver } from '@hookform/resolvers/zod';
import { useForm, type UseFormSetError } from 'react-hook-form';
import { z } from 'zod';
import type { DocenteGestionado, ValoresDocente } from '../types';

const esquemaDocente = z.object({
  numero_documento: z.string().min(1, 'Ingrese el número de documento.').max(30),
  nombres: z.string().min(1, 'Ingrese los nombres.').max(120),
  apellidos: z.string().min(1, 'Ingrese los apellidos.').max(120),
  correo: z.string().email('Ingrese un correo válido.').max(180),
  telefono: z.string().min(1, 'Ingrese el teléfono.').max(30),
});

interface DocenteFormProps {
  docente?: DocenteGestionado;
  onGuardar: (
    valores: ValoresDocente,
    establecerError: UseFormSetError<ValoresDocente>,
  ) => Promise<boolean>;
  onCancelar: () => void;
}

const DocenteForm = ({ docente, onGuardar, onCancelar }: DocenteFormProps) => {
  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<ValoresDocente>({
    resolver: zodResolver(esquemaDocente),
    defaultValues: {
      numero_documento: docente?.numero_documento ?? '',
      nombres: docente?.nombres ?? '',
      apellidos: docente?.apellidos ?? '',
      correo: docente?.correo ?? '',
      telefono: docente?.telefono ?? '',
    },
  });
  const enviar = async (valores: ValoresDocente): Promise<void> => {
    await onGuardar(valores, setError);
  };

  return (
    <form className="mt-6 grid gap-4 sm:grid-cols-2" onSubmit={handleSubmit(enviar)}>
      <label className="field-label">
        Número de documento
        <input className="field-input" {...register('numero_documento')} />
        {errors.numero_documento && (
          <span className="field-error">{errors.numero_documento.message}</span>
        )}
      </label>
      <label className="field-label">
        Nombres
        <input className="field-input" {...register('nombres')} />
        {errors.nombres && <span className="field-error">{errors.nombres.message}</span>}
      </label>
      <label className="field-label">
        Apellidos
        <input className="field-input" {...register('apellidos')} />
        {errors.apellidos && <span className="field-error">{errors.apellidos.message}</span>}
      </label>
      <label className="field-label">
        Correo personal
        <input className="field-input" type="email" {...register('correo')} />
        {errors.correo && <span className="field-error">{errors.correo.message}</span>}
      </label>
      <label className="field-label">
        Teléfono
        <input className="field-input" type="tel" {...register('telefono')} />
        {errors.telefono && <span className="field-error">{errors.telefono.message}</span>}
      </label>
      <div className="flex items-center gap-3 sm:col-span-2">
        <button className="primary-button" disabled={isSubmitting} type="submit">
          Guardar docente
        </button>
        <button className="secondary-button" onClick={onCancelar} type="button">
          Cancelar
        </button>
      </div>
    </form>
  );
};

export { DocenteForm };
