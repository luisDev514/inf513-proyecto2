import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Pagination } from '../../../components/Pagination';
import { ApiError } from '../../../services/api';
import { OfertasDisponiblesTable } from '../components/OfertasDisponiblesTable';
import {
  listarOfertasDisponibles,
  obtenerPermisosMisPostulaciones,
} from '../services/postulacionesService';
import type { OfertaDisponible, PermisosMisPostulaciones } from '../types';

const OfertasDisponiblesPage = () => {
  const [ofertas, setOfertas] = useState<OfertaDisponible[]>([]);
  const [permisos, setPermisos] = useState<PermisosMisPostulaciones | null>(null);
  const [pagina, setPagina] = useState(1);
  const [ultimaPagina, setUltimaPagina] = useState(1);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [cargando, setCargando] = useState(true);

  useEffect(() => {
    const controlador = new AbortController();
    const cargar = async (): Promise<void> => {
      setCargando(true);
      try {
        const permisosActuales = await obtenerPermisosMisPostulaciones(controlador.signal);
        setPermisos(permisosActuales);
        if (!permisosActuales.ofertas) return;
        const respuesta = await listarOfertasDisponibles(pagina, controlador.signal);
        setOfertas(respuesta.data);
        setUltimaPagina(respuesta.last_page ?? respuesta.meta?.last_page ?? 1);
        setMensaje(null);
      } catch (error: unknown) {
        if (controlador.signal.aborted) return;
        setMensaje(
          error instanceof ApiError && error.status === 401
            ? 'Inicie sesión para consultar las ofertas disponibles.'
            : error instanceof Error
              ? error.message
              : 'No fue posible cargar las ofertas.',
        );
      } finally {
        if (!controlador.signal.aborted) setCargando(false);
      }
    };
    void cargar();
    return () => controlador.abort();
  }, [pagina]);

  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex flex-wrap items-center justify-between gap-4">
          <div>
            <h1 className="page-heading">Ofertas disponibles</h1>
            <p className="page-description">
              Ofertas de convocatorias publicadas dentro del periodo de postulación.
            </p>
          </div>
          {permisos?.listar && (
            <Link className="secondary-button" to="/mis-postulaciones">
              Mis postulaciones
            </Link>
          )}
        </header>
        {mensaje && (
          <p className="mt-4 feedback-error" role="alert">
            {mensaje}
          </p>
        )}
        {cargando ? (
          <p className="mt-6" role="status">
            Cargando ofertas…
          </p>
        ) : permisos?.ofertas ? (
          <>
            <OfertasDisponiblesTable ofertas={ofertas} />
            <Pagination pagina={pagina} ultimaPagina={ultimaPagina} onCambiarPagina={setPagina} />
          </>
        ) : permisos ? (
          <p className="mt-6" role="alert">
            No tiene privilegio para consultar ofertas.
          </p>
        ) : null}
      </section>
    </main>
  );
};

export { OfertasDisponiblesPage };
