import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { ApiError } from '../../../services/api';
import { consultarUsuario, obtenerPermisosUsuarios } from '../services/usuariosService';
import type { PermisosUsuarios, UsuarioGestionado } from '../types';

const UsuarioDetallePage = () => {
  const { id } = useParams<{ id: string }>();
  const [usuario, setUsuario] = useState<UsuarioGestionado | null>(null);
  const [permisos, setPermisos] = useState<PermisosUsuarios | null>(null);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [cargando, setCargando] = useState(true);

  useEffect(() => {
    let activo = true;
    const cargar = async (): Promise<void> => {
      if (!id || !/^\d+$/.test(id)) {
        setMensaje('El identificador de usuario no es válido.');
        setCargando(false);
        return;
      }

      try {
        const permisosActuales = await obtenerPermisosUsuarios();
        if (!activo) return;
        setPermisos(permisosActuales);
        if (!permisosActuales.consultar) {
          setMensaje('No tiene privilegio para consultar usuarios.');
          return;
        }
        setUsuario(await consultarUsuario(id));
      } catch (error: unknown) {
        if (!activo) return;
        setMensaje(
          error instanceof ApiError && error.status === 404
            ? 'El usuario solicitado no existe.'
            : error instanceof Error
              ? error.message
              : 'No fue posible consultar el usuario.',
        );
      } finally {
        if (activo) setCargando(false);
      }
    };

    void cargar();
    return () => {
      activo = false;
    };
  }, [id]);

  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex flex-wrap items-center justify-between gap-4">
          <h1 className="page-heading">Detalle de usuario</h1>
          <Link className="secondary-button" to="/usuarios">
            Volver al listado
          </Link>
        </header>
        {mensaje && (
          <p className="mt-4 feedback-error" role="alert">
            {mensaje}
          </p>
        )}
        {cargando ? (
          <p className="mt-6" role="status">
            Cargando usuario…
          </p>
        ) : usuario && permisos?.consultar ? (
          <dl className="mt-6 grid gap-4 sm:grid-cols-2">
            <div className="rounded-xl bg-surface-page p-4">
              <dt className="text-sm text-secondary">Persona</dt>
              <dd className="mt-1 font-medium">
                {[usuario.persona.nombres, usuario.persona.apellidos].filter(Boolean).join(' ') ||
                  '—'}
              </dd>
            </div>
            <div className="rounded-xl bg-surface-page p-4">
              <dt className="text-sm text-secondary">Nombre de usuario</dt>
              <dd className="mt-1 font-medium">{usuario.nombre_usuario}</dd>
            </div>
            <div className="rounded-xl bg-surface-page p-4">
              <dt className="text-sm text-secondary">Correo de acceso</dt>
              <dd className="mt-1 font-medium">{usuario.correo_acceso}</dd>
            </div>
            <div className="rounded-xl bg-surface-page p-4">
              <dt className="text-sm text-secondary">Correo personal</dt>
              <dd className="mt-1 font-medium">{usuario.persona.correo ?? '—'}</dd>
            </div>
            <div className="rounded-xl bg-surface-page p-4">
              <dt className="text-sm text-secondary">Rol</dt>
              <dd className="mt-1 font-medium">{usuario.rol ?? '—'}</dd>
            </div>
            <div className="rounded-xl bg-surface-page p-4">
              <dt className="text-sm text-secondary">Estado</dt>
              <dd className="mt-1 font-medium">{usuario.estado}</dd>
            </div>
          </dl>
        ) : null}
      </section>
    </main>
  );
};

export { UsuarioDetallePage };
