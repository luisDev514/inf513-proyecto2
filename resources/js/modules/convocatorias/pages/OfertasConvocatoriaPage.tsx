import { useCallback, useEffect, useState } from 'react';
import { Link, useLocation, useNavigate, useParams } from 'react-router-dom';
import { ApiError } from '../../../services/api';
import { OfertasTable } from '../components/OfertasTable';
import { listarOfertas, obtenerPermisosOfertas } from '../services/ofertasService';
import type { OfertaConvocatoria, PermisosOfertas } from '../types';

const OfertasConvocatoriaPage = () => {
  const { idConvocatoria } = useParams<{ idConvocatoria: string }>();
  const navigate = useNavigate();
  const location = useLocation();
  const idConvocatoriaNumero = Number(idConvocatoria);
  const [permisos, setPermisos] = useState<PermisosOfertas | null>(null);
  const [ofertas, setOfertas] = useState<OfertaConvocatoria[]>([]);
  const [cargando, setCargando] = useState(true);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const confirmacion = (location.state as { confirmacion?: string } | null)?.confirmacion;

  const cargar = useCallback(async (): Promise<void> => {
    if (!Number.isInteger(idConvocatoriaNumero) || idConvocatoriaNumero < 1) {
      setMensaje('El identificador de convocatoria no es válido.');
      setCargando(false);
      return;
    }

    setCargando(true);
    try {
      const nuevosPermisos = await obtenerPermisosOfertas(idConvocatoriaNumero);
      setPermisos(nuevosPermisos);
      if (nuevosPermisos.listar) {
        setOfertas(await listarOfertas(idConvocatoriaNumero));
      } else {
        setOfertas([]);
      }
      setMensaje(null);
    } catch (error: unknown) {
      setMensaje(
        error instanceof ApiError && error.status === 404
          ? 'La convocatoria solicitada no existe.'
          : error instanceof Error
            ? error.message
            : 'No fue posible cargar las ofertas.',
      );
    } finally {
      setCargando(false);
    }
  }, [idConvocatoriaNumero]);

  useEffect(() => {
    void cargar();
  }, [cargar]);

  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <Link className="text-link" to="/convocatorias">
          Volver a convocatorias
        </Link>
        <header className="mt-4 flex flex-wrap items-center justify-between gap-4">
          <h1 className="page-heading">
            Ofertas de la convocatoria {permisos?.numero_convocatoria ?? '—'}/
            {permisos?.gestion_convocatoria ?? '—'}
          </h1>
          {permisos?.registrar && permisos.configurable && (
            <Link
              className="primary-button"
              to={`/convocatorias/${idConvocatoriaNumero}/ofertas/crear`}
            >
              Nueva oferta
            </Link>
          )}
        </header>
        {permisos?.estado_convocatoria && (
          <p className="mt-2 text-sm text-secondary">
            Estado de convocatoria: {permisos.estado_convocatoria}
          </p>
        )}
        {permisos?.configurable === false && (
          <p className="mt-4 rounded-lg bg-amber-100 p-3 text-sm text-amber-900" role="status">
            La convocatoria publicada bloquea la modificación de ofertas y áreas.
          </p>
        )}
        {mensaje && (
          <p className="mt-4 feedback-error" role="alert">
            {mensaje}
          </p>
        )}
        {confirmacion && (
          <p className="mt-4 rounded-lg bg-green-50 p-3 text-sm text-green-800" role="status">
            {confirmacion}
          </p>
        )}
        {cargando ? (
          <p className="mt-6" role="status">
            Cargando ofertas…
          </p>
        ) : permisos?.listar ? (
          <OfertasTable
            ofertas={ofertas}
            puedeConsultar={permisos.consultar}
            puedeEditar={permisos.editar && permisos.configurable}
            onConsultar={(oferta) =>
              navigate(`/convocatorias/${idConvocatoriaNumero}/ofertas/${oferta.id_oferta}`)
            }
            onEditar={(oferta) =>
              navigate(`/convocatorias/${idConvocatoriaNumero}/ofertas/${oferta.id_oferta}/editar`)
            }
          />
        ) : permisos ? (
          <p className="mt-6">No tiene privilegio para listar ofertas.</p>
        ) : null}
      </section>
    </main>
  );
};

export { OfertasConvocatoriaPage };
