import { useEffect, useState } from 'react';
import { Link, useLocation, useParams } from 'react-router-dom';
import { ApiError } from '../../../services/api';
import {
  consultarExpediente,
  obtenerPermisosMisPostulaciones,
  rutaArchivoDocumento,
} from '../services/postulacionesService';
import type { ExpedienteDigital } from '../types';

const ExpedientePage = () => {
  const location = useLocation();
  const { idConvocatoria } = useParams();
  const [expediente, setExpediente] = useState<ExpedienteDigital | null>(null);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [cargando, setCargando] = useState(true);

  useEffect(() => {
    const controlador = new AbortController();
    const cargar = async (): Promise<void> => {
      if (!idConvocatoria || !Number.isInteger(Number(idConvocatoria))) {
        setMensaje('La convocatoria indicada no es válida.');
        setCargando(false);
        return;
      }
      try {
        const permisos = await obtenerPermisosMisPostulaciones(controlador.signal);
        if (!permisos.listar) {
          setMensaje('No tiene privilegio para consultar su expediente digital.');
          return;
        }
        setExpediente(await consultarExpediente(Number(idConvocatoria), controlador.signal));
        const estado = location.state as { mensaje?: string } | null;
        if (estado?.mensaje) setMensaje(estado.mensaje);
      } catch (error: unknown) {
        if (controlador.signal.aborted) return;
        setMensaje(
          error instanceof ApiError && error.status === 401
            ? 'Inicie sesión para consultar su expediente.'
            : error instanceof Error
              ? error.message
              : 'No fue posible consultar el expediente.',
        );
      } finally {
        if (!controlador.signal.aborted) setCargando(false);
      }
    };
    void cargar();
    return () => controlador.abort();
  }, [idConvocatoria, location.state]);

  const evaluacionIniciada = Boolean(
    expediente?.convocatoria.fecha_inicio_evaluacion &&
    new Date(expediente.convocatoria.fecha_inicio_evaluacion).getTime() <= Date.now(),
  );
  const documentosPorTipo = new Map(
    expediente?.documentos.map((documento) => [documento.id_tipo_documento, documento]) ?? [],
  );

  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex flex-wrap items-center justify-between gap-4">
          <div>
            <h1 className="page-heading">Expediente digital</h1>
            {expediente && (
              <p className="page-description">
                Convocatoria {expediente.convocatoria.numero ?? '—'} /{' '}
                {expediente.convocatoria.gestion ?? '—'}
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
            Cargando expediente…
          </p>
        ) : expediente ? (
          <>
            <section className="content-section">
              <div className="flex flex-wrap items-center justify-between gap-3">
                <h2 className="section-heading">Documentos de la convocatoria</h2>
                {evaluacionIniciada && (
                  <p className="feedback-warning text-sm">
                    La evaluación inició; los documentos están bloqueados.
                  </p>
                )}
              </div>
              {expediente.tipos_documento.length ? (
                <div className="mt-4 overflow-x-auto">
                  <table className="data-table">
                    <thead>
                      <tr>
                        <th>Tipo de documento</th>
                        <th>Estado</th>
                        <th>Fecha de carga</th>
                        <th>Acciones</th>
                      </tr>
                    </thead>
                    <tbody>
                      {expediente.tipos_documento.map((tipo) => {
                        const documento = documentosPorTipo.get(tipo.id_tipo_documento);
                        return (
                          <tr key={tipo.id_tipo_documento}>
                            <td>
                              <span className="font-medium">{tipo.nombre}</span>
                              {tipo.descripcion && (
                                <span className="mt-1 block text-xs text-secondary">
                                  {tipo.descripcion}
                                </span>
                              )}
                            </td>
                            <td>{documento ? 'Cargado y reutilizable' : 'Pendiente'}</td>
                            <td>
                              {documento?.fecha_carga
                                ? new Date(documento.fecha_carga).toLocaleString()
                                : '—'}
                            </td>
                            <td>
                              <div className="flex flex-wrap gap-3">
                                {documento && (
                                  <a
                                    className="text-link"
                                    download
                                    href={rutaArchivoDocumento(documento.id_documento)}
                                  >
                                    Consultar
                                  </a>
                                )}
                                {!evaluacionIniciada && (
                                  <Link
                                    className="text-link"
                                    to={`/mis-postulaciones/expediente/${expediente.convocatoria.id_convocatoria}/documentos/cargar?idTipoDocumento=${tipo.id_tipo_documento}`}
                                  >
                                    {documento ? 'Reemplazar' : 'Cargar'}
                                  </Link>
                                )}
                              </div>
                            </td>
                          </tr>
                        );
                      })}
                    </tbody>
                  </table>
                </div>
              ) : (
                <p className="mt-4 text-sm text-secondary">
                  El catálogo no contiene tipos de documento.
                </p>
              )}
            </section>
            <section className="content-section">
              <h2 className="section-heading">Requisitos asociados a cada postulación</h2>
              {expediente.postulaciones.length ? (
                <div className="mt-4 space-y-5">
                  {expediente.postulaciones.map((postulacion) => (
                    <article
                      className="rounded-xl border border-line-default p-4"
                      key={postulacion.id_postulacion}
                    >
                      <h3 className="font-semibold">
                        Postulación #{postulacion.id_postulacion} · {postulacion.oferta.tipo}
                      </h3>
                      {postulacion.requisitos.length ? (
                        <ul className="mt-3 space-y-3">
                          {postulacion.requisitos.map((requisito) => (
                            <li
                              className="border-t border-line-default pt-3"
                              key={requisito.id_verificacion}
                            >
                              <p className="font-medium">{requisito.nombre ?? 'Requisito'}</p>
                              <p className="mt-1 text-sm">
                                Estado de revisión: {requisito.estado ?? 'Pendiente'}
                              </p>
                              {requisito.observaciones && (
                                <p className="mt-1 text-sm text-rose-700 dark:text-rose-300">
                                  Observaciones: {requisito.observaciones}
                                </p>
                              )}
                              {requisito.fecha_limite_subsanacion && (
                                <p className="mt-1 text-sm">
                                  Plazo de subsanación:{' '}
                                  {new Date(requisito.fecha_limite_subsanacion).toLocaleString()}
                                </p>
                              )}
                              {requisito.descripcion && (
                                <p className="mt-1 text-sm text-secondary">
                                  {requisito.descripcion}
                                </p>
                              )}
                              {requisito.documentos.length ? (
                                <ul className="mt-2 space-y-1">
                                  {requisito.documentos.map((documento) => (
                                    <li key={documento.id_documento}>
                                      <a
                                        className="text-link text-sm"
                                        download
                                        href={rutaArchivoDocumento(documento.id_documento)}
                                      >
                                        {documento.tipo ?? 'Documento'} · Consultar
                                      </a>
                                    </li>
                                  ))}
                                </ul>
                              ) : (
                                <p className="mt-2 text-sm text-secondary">
                                  Sin documento asociado todavía.
                                </p>
                              )}
                              {!evaluacionIniciada && (
                                <Link
                                  className="mt-2 inline-flex text-link"
                                  to={`/mis-postulaciones/expediente/${expediente.convocatoria.id_convocatoria}/documentos/cargar?idConvocatoriaRequisito=${requisito.id_convocatoria_requisito}`}
                                >
                                  Cargar documento para este requisito
                                </Link>
                              )}
                              {requisito.estado === 'Observado' &&
                                requisito.fecha_limite_subsanacion &&
                                new Date(requisito.fecha_limite_subsanacion).getTime() >=
                                  Date.now() && (
                                  <Link
                                    className="mt-2 ml-3 inline-flex text-link"
                                    to={`/mis-postulaciones/${postulacion.id_postulacion}/subsanar/${requisito.id_verificacion}?convocatoria=${expediente.convocatoria.id_convocatoria}`}
                                  >
                                    Subsanar requisito observado
                                  </Link>
                                )}
                            </li>
                          ))}
                        </ul>
                      ) : (
                        <p className="mt-3 text-sm text-secondary">
                          Esta oferta no tiene requisitos aplicables.
                        </p>
                      )}
                    </article>
                  ))}
                </div>
              ) : (
                <p className="mt-4 text-sm text-secondary">
                  Todavía no hay postulaciones propias en esta convocatoria. Los documentos cargados
                  aquí podrán reutilizarse al postular.
                </p>
              )}
            </section>
          </>
        ) : null}
      </section>
    </main>
  );
};

export { ExpedientePage };
