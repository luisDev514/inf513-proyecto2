import { zodResolver } from '@hookform/resolvers/zod';
import { useForm, type UseFormSetError } from 'react-hook-form';
import {
  esquemaUsuarioInstitucional,
  type ValoresUsuarioInstitucional,
} from '../../../features/auth';
import type { PersonaDisponible, RolDisponible } from '../types';

interface UsuarioInstitucionalFormProps {
  personas: PersonaDisponible[];
  roles: RolDisponible[];
  onRegistrar: (
    valores: ValoresUsuarioInstitucional,
    establecerError: UseFormSetError<ValoresUsuarioInstitucional>,
  ) => Promise<boolean>;
  onCancel: () => void;
}

const UsuarioInstitucionalForm = ({
  personas,
  roles,
  onRegistrar,
  onCancel,
}: UsuarioInstitucionalFormProps) => {
  const {
    register,
    handleSubmit,
    reset,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<ValoresUsuarioInstitucional>({ resolver: zodResolver(esquemaUsuarioInstitucional) });

  const enviar = async (valores: ValoresUsuarioInstitucional): Promise<void> => {
    const registrado = await onRegistrar(valores, setError);
    if (registrado) reset();
  };

  return (
    <form className="mt-6 grid gap-4 sm:grid-cols-2" onSubmit={handleSubmit(enviar)}>
      <h2 className="text-lg font-semibold sm:col-span-2">Registrar cuenta institucional</h2>
      <label className="field-label">
        Persona docente
        <select className="field-input" {...register('id_persona')}>
          <option value="">Seleccione persona docente</option>
          {personas.map((persona) => (
            <option key={persona.id_persona} value={persona.id_persona}>
              {persona.nombres} {persona.apellidos} · {persona.numero_documento}
            </option>
          ))}
        </select>
        {errors.id_persona && <span className="field-error">{errors.id_persona.message}</span>}
      </label>
      <label className="field-label">
        Rol
        <select className="field-input" {...register('id_rol')}>
          <option value="">Seleccione rol</option>
          {roles.map((rol) => (
            <option key={rol.id_rol} value={rol.id_rol}>
              {rol.nombre}
            </option>
          ))}
        </select>
        {errors.id_rol && <span className="field-error">{errors.id_rol.message}</span>}
      </label>
      <label className="field-label">
        Nombre de usuario
        <input className="field-input" autoComplete="username" {...register('nombre_usuario')} />
        {errors.nombre_usuario && (
          <span className="field-error">{errors.nombre_usuario.message}</span>
        )}
      </label>
      <label className="field-label">
        Correo de acceso
        <input className="field-input" type="email" {...register('correo_acceso')} />
        {errors.correo_acceso && (
          <span className="field-error">{errors.correo_acceso.message}</span>
        )}
      </label>
      <label className="field-label">
        Contraseña inicial
        <input
          className="field-input"
          type="password"
          autoComplete="new-password"
          {...register('password')}
        />
        {errors.password && <span className="field-error">{errors.password.message}</span>}
      </label>
      <div className="flex items-center gap-3 sm:col-span-2">
        <button className="primary-button" disabled={isSubmitting} type="submit">
          Guardar usuario
        </button>
        <button className="secondary-button" onClick={onCancel} type="button">
          Cancelar
        </button>
      </div>
    </form>
  );
};

export { UsuarioInstitucionalForm };
