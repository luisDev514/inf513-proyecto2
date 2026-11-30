import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ApiError } from '../../../services/api';
import {
  consultarOfertaDisponible,
  obtenerPermisosMisPostulaciones,
  registrarPostulacion,
} from '../services/postulacionesService';
import type { OfertaDisponible, PermisosMisPostulaciones } from '../types';

const OfertaDisponiblePage = () => {
  const { idOferta } = useParams();
  const navigate = useNavigate();
  const [oferta, setOferta] = useState<OfertaDisponible | null>(null);
  const [permisos, setPermisos] = useState<PermisosMisPostulaciones | null>(null);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [cargando, setCargando] = useState(true);
  const [enviando, setEnviando] = useState(false);

  useEffect(() => {
    const controlador = new AbortController();
    const cargar = async (): Promise<void> => {
      if (!idOferta || !Number.isInteger(Number(idOferta))) {
        setMensaje('La oferta indicada no es válida.');
        setCargando(false);
        return;
      }
      try {
        const permisosActuales = await obtenerPermisosMisPostulaciones(controlador.signal);
        setPermisos(permisosActuales);
        setOferta(await consultarOfertaDisponible(Number(idOferta), controlador.signal));
      } catch (error: unknown) {
        if (controlador.signal.aborted) return;
        setMensaje(
          error instanceof ApiError && error.status === 401
            ? 'Inicie sesión para consultar esta oferta.'
            : error instanceof Error
              ? error.message
              : 'No fue posible consultar la oferta.',
        );
      } finally {
        if (!controlador.signal.aborted) setCargando(false);
      }
    };
    void cargar();
    return () => controlador.abort();
  }, [idOferta]);

  const postular = async (): Promise<void> => {
    if (!oferta) return;
    setEnviando(true);
    setMensaje(null);
    try {
      await registrarPostulacion(oferta.id_oferta);
      navigate('/mis-postulaciones', {
        replace: true,
        state: { mensaje: 'La postulación fue registrada.' },
      });
    } catch (error: unknown) {
      setMensaje(
        error instanceof Error ? error.message : 'No fue posible registrar la postulación.',
      );
    } finally {
      setEnviando(false);
    }
  };

  const documentosRequeridos =
    oferta?.requisitos?.map((requisito) => {
      const tipo = oferta.tipos_documento?.find(
        (documento) =>
          documento.nombre
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLocaleLowerCase()
            .trim() ===
          requisito.tipo_acreditacion
            ?.normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLocaleLowerCase()
            .trim(),
      );
      return { requisito, tipo };
    }) ?? [];
  const cupoAlcanzado = (oferta?.postulaciones_vigentes ?? 0) >= (oferta?.max_postulaciones ?? 0);
  const puedePostular = Boolean(
    permisos?.registrar && oferta?.formulario_meritos_cargado && !cupoAlcanzado,
  );

  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex flex-wrap items-center justify-between gap-4">
          <div>
            <h1 className="page-heading">Detalle de oferta</h1>
            {oferta && (
              <p className="page-description">
                Convocatoria {oferta.numero_convocatoria ?? '—'} / {oferta.gestion ?? '—'}
              </p>
            )}
          </div>
          <Link className="secondary-button" to="/postulaciones/ofertas">
            Volver a ofertas
          </Link>
        </header>
        {mensaje && (
          <p className="mt-4 feedback-error" role="alert">
            {mensaje}
          </p>
        )}
        {cargando ? (
          <p className="mt-6" role="status">
            Cargando detalle…
          </p>
        ) : oferta ? (
          <>
            <dl className="content-section grid gap-4 sm:grid-cols-2">
              <div>
                <dt className="field-label">Tipo de auxiliatura</dt>
                <dd>{oferta.tipo}</dd>
              </div>
              <div>
                <dt className="field-label">Oferta</dt>
                <dd>{oferta.descripcion ?? 'Sin descripción'}</dd>
              </div>
              <div>
                <dt className="field-label">Cantidad de plazas</dt>
                <dd>{oferta.cantidad_plazas}</dd>
              </div>
              <div>
                <dt className="field-label">Límite de postulaciones</dt>
                <dd>
                  {oferta.postulaciones_vigentes} de {oferta.max_postulaciones}
                </dd>
              </div>
            </dl>
            <section className="content-section">
              <h2 className="section-heading">Requisitos de la convocatoria</h2>
              {documentosRequeridos.length ? (
                <ul className="mt-4 space-y-3">
                  {documentosRequeridos.map(({ requisito, tipo }) => (
                    <li
                      className="rounded-xl border border-line-default p-4"
                      key={requisito.id_convocatoria_requisito}
                    >
                      <p className="font-medium">{requisito.nombre}</p>
                      {requisito.descripcion && (
                        <p className="mt-1 text-sm text-secondary">{requisito.descripcion}</p>
                      )}
                      <p className="mt-2 text-sm text-secondary">
                        Acreditación: {requisito.tipo_acreditacion ?? 'No especificada'}
                      </p>
                      {!tipo && (
                        <p className="mt-2 feedback-warning text-sm">
                          No hay un tipo documental del catálogo que coincida con esta acreditación.
                        </p>
                      )}
                    </li>
                  ))}
                </ul>
              ) : (
                <p className="mt-3 text-sm text-secondary">
                  Esta oferta no tiene requisitos de convocatoria aplicables.
                </p>
              )}
            </section>
            <section className="content-section">
              <h2 className="section-heading">Expediente digital</h2>
              <p className="page-description">
                El formulario oficial de méritos es obligatorio y se reutiliza en las postulaciones
                a esta convocatoria.
              </p>
              <p className="mt-3 text-sm">
                Formulario de méritos:{' '}
                {oferta.formulario_meritos_cargado ? 'Cargado' : 'Pendiente de cargar'}
              </p>
              {oferta.tipo_documento_meritos && !oferta.formulario_meritos_cargado && (
                <Link
                  className="mt-3 inline-flex text-link"
                  to={`/mis-postulaciones/expediente/${oferta.id_convocatoria}/documentos/cargar?idTipoDocumento=${oferta.tipo_documento_meritos.id_tipo_documento}`}
                >
                  Cargar formulario de méritos
                </Link>
              )}
              <Link
                className="mt-3 block text-link"
                to={`/mis-postulaciones/expediente/${oferta.id_convocatoria}`}
              >
                Abrir expediente de la convocatoria
              </Link>
            </section>
            {cupoAlcanzado && (
              <p className="mt-4 feedback-warning" role="status">
                Alcanzó el máximo de postulaciones para esta convocatoria.
              </p>
            )}
            {permisos?.registrar && !oferta.tipo_documento_meritos && (
              <p className="mt-4 feedback-error" role="alert">
                El catálogo todavía no define el formulario de méritos; no se puede registrar la
                postulación.
              </p>
            )}
            {permisos?.registrar &&
              oferta.tipo_documento_meritos &&
              !oferta.formulario_meritos_cargado && (
                <p className="mt-4 feedback-warning" role="status">
                  Cargue el formulario de méritos antes de postular.
                </p>
              )}
            {permisos?.registrar && (
              <button
                className="primary-button mt-6"
                disabled={!puedePostular || enviando}
                onClick={() => void postular()}
                type="button"
              >
                {enviando ? 'Registrando…' : 'Registrar postulación'}
              </button>
            )}
          </>
        ) : null}
      </section>
    </main>
  );
};

export { OfertaDisponiblePage };
