import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import type { UseFormSetError } from 'react-hook-form';
import { ApiError } from '../../../services/api';
import type { ValoresUsuarioInstitucional } from '../../../features/auth';
import { UsuarioInstitucionalForm } from '../components/UsuarioInstitucionalForm';
import {
  listarPersonasDisponibles,
  listarRolesDisponibles,
  obtenerPermisosUsuarios,
  registrarUsuarioInstitucional,
} from '../services/usuariosService';
import type { PermisosUsuarios, PersonaDisponible, RolDisponible } from '../types';

const CrearUsuarioPage = () => {
  const navigate = useNavigate();
  const [permisos, setPermisos] = useState<PermisosUsuarios | null>(null);
  const [personas, setPersonas] = useState<PersonaDisponible[]>([]);
  const [roles, setRoles] = useState<RolDisponible[]>([]);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [cargando, setCargando] = useState(true);

  useEffect(() => {
    const cargar = async (): Promise<void> => {
      try {
        const permisosActuales = await obtenerPermisosUsuarios();
        setPermisos(permisosActuales);
        if (!permisosActuales.registrar) return;
        const [personasDisponibles, rolesDisponibles] = await Promise.all([
          listarPersonasDisponibles(),
          listarRolesDisponibles(),
        ]);
        setPersonas(personasDisponibles);
        setRoles(rolesDisponibles);
      } catch (error: unknown) {
        setMensaje(error instanceof Error ? error.message : 'No fue posible cargar el formulario.');
      } finally {
        setCargando(false);
      }
    };
    void cargar();
  }, []);

  const registrar = async (
    valores: ValoresUsuarioInstitucional,
    establecerError: UseFormSetError<ValoresUsuarioInstitucional>,
  ): Promise<boolean> => {
    try {
      await registrarUsuarioInstitucional({
        ...valores,
        id_persona: Number(valores.id_persona),
        id_rol: Number(valores.id_rol),
      });
      navigate('/usuarios', {
        replace: true,
        state: { mensaje: 'La cuenta institucional fue registrada.' },
      });
      return true;
    } catch (error: unknown) {
      if (error instanceof ApiError && error.validationErrors) {
        Object.entries(error.validationErrors).forEach(([campo, mensajes]) =>
          establecerError(campo as keyof ValoresUsuarioInstitucional, { message: mensajes[0] }),
        );
      } else {
        setMensaje(error instanceof Error ? error.message : 'No fue posible registrar la cuenta.');
      }
      return false;
    }
  };

  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex items-center justify-between gap-4">
          <h1 className="text-2xl font-semibold">Nuevo usuario</h1>
        </header>
        {mensaje && (
          <p className="mt-4 feedback-error" role="alert">
            {mensaje}
          </p>
        )}
        {cargando ? (
          <p className="mt-6" role="status">
            Cargando formulario…
          </p>
        ) : permisos?.registrar ? (
          <UsuarioInstitucionalForm
            personas={personas}
            roles={roles}
            onRegistrar={registrar}
            onCancel={() => navigate('/usuarios')}
          />
        ) : permisos ? (
          <p className="mt-6" role="alert">
            No tiene privilegio para registrar usuarios.
          </p>
        ) : null}
      </section>
    </main>
  );
};

export { CrearUsuarioPage };
