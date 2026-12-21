import { useEffect, useState } from 'react';
import { Link, useLocation } from 'react-router-dom';
import { ApiError } from '../../../services/api';
import {
  listarMisPostulaciones,
  obtenerPermisosMisPostulaciones,
} from '../services/postulacionesService';
import { PostulacionesTable } from '../components/PostulacionesTable';
import type { PermisosMisPostulaciones, PostulacionPropia } from '../types';

const MisPostulacionesPage = () => {
  const location = useLocation();
  const [postulaciones, setPostulaciones] = useState<PostulacionPropia[]>([]);
  const [permisos, setPermisos] = useState<PermisosMisPostulaciones | null>(null);
  const [pagina, setPagina] = useState(1);
  const [ultimaPagina, setUltimaPagina] = useState(1);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [mensajeExitoso, setMensajeExitoso] = useState(false);
  const [cargando, setCargando] = useState(true);

  useEffect(() => {
    const controlador = new AbortController();

    const cargar = async (): Promise<void> => {
      setCargando(true);
      setMensaje(null);
      try {
        const permisosActuales = await obtenerPermisosMisPostulaciones(controlador.signal);
        setPermisos(permisosActuales);
        if (!permisosActuales.listar) {
          setPostulaciones([]);
          setMensajeExitoso(false);
          setMensaje('No tiene privilegio para consultar sus postulaciones.');
          return;
        }
        const respuesta = await listarMisPostulaciones(pagina, controlador.signal);
        setPostulaciones(respuesta.data);
        setUltimaPagina(respuesta.meta?.last_page ?? respuesta.last_page ?? 1);
        const estado = location.state as { mensaje?: string } | null;
        if (estado?.mensaje) {
          setMensajeExitoso(true);
          setMensaje(estado.mensaje);
        }
      } catch (error: unknown) {
        if (controlador.signal.aborted) return;
        setMensajeExitoso(false);
        setMensaje(
          error instanceof ApiError && error.status === 401
            ? 'Inicie sesión para consultar sus postulaciones.'
            : error instanceof Error
              ? error.message
              : 'No fue posible consultar sus postulaciones.',
        );
      } finally {
        if (!controlador.signal.aborted) setCargando(false);
      }
    };

    void cargar();
    return () => controlador.abort();
  }, [location.state, pagina]);

  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex flex-wrap items-center justify-between gap-4">
          <div>
            <h1 className="page-heading">Mis postulaciones</h1>
            <p className="page-description">
              Consulte sus postulaciones y el estado de habilitación registrado para cada una.
            </p>
          </div>
          {permisos?.ofertas && (
            <Link className="primary-button" to="/postulaciones/ofertas">
              Consultar ofertas disponibles
            </Link>
          )}
        </header>
        {mensaje && (
          <div className="mt-5" role={mensajeExitoso ? 'status' : 'alert'}>
            <p className={mensajeExitoso ? 'feedback-success' : 'feedback-error'}>{mensaje}</p>
            {mensaje.startsWith('Inicie sesión') && (
              <Link className="mt-2 inline-block text-sm text-blue-700 underline" to="/login">
                Iniciar sesión
              </Link>
            )}
          </div>
        )}
        {cargando ? (
          <p className="mt-6 text-sm text-slate-600 dark:text-slate-300" role="status">
            Cargando sus postulaciones…
          </p>
        ) : permisos?.listar ? (
          postulaciones.length === 0 ? (
            <p className="mt-6 rounded-xl bg-slate-50 p-5 text-sm text-slate-600 dark:bg-slate-800 dark:text-slate-300">
              Aún no tiene postulaciones registradas.
            </p>
          ) : (
            <PostulacionesTable
              postulaciones={postulaciones}
              pagina={pagina}
              ultimaPagina={ultimaPagina}
              onCambiarPagina={setPagina}
            />
          )
        ) : null}
      </section>
    </main>
  );
};

export { MisPostulacionesPage };
