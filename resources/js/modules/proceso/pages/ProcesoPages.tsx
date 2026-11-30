import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { Pagination } from '../../../components/Pagination';
import {
  detalleAuditoria,
  detalleProceso,
  listarAuditorias,
  listarProceso,
} from '../services/procesoService';
import type { AuditoriaCalificacion, Paginated, ProcesoConvocatoria } from '../types';

const ProcesoPage = () => {
  const [page, setPage] = useState(1);
  const [rows, setRows] = useState<ProcesoConvocatoria[]>([]);
  const [last, setLast] = useState(1);
  const [error, setError] = useState('');
  useEffect(() => {
    void listarProceso(page)
      .then((r) => {
        setRows(r.data);
        setLast(r.last_page);
      })
      .catch((e: unknown) => setError(e instanceof Error ? e.message : 'No se cargó el proceso.'));
  }, [page]);
  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <h1 className="page-heading">Seguimiento del proceso</h1>
        {error && <p className="feedback-error">{error}</p>}
        <div className="mt-5 overflow-x-auto">
          <table className="data-table">
            <thead>
              <tr>
                <th>Convocatoria</th>
                <th>Estado</th>
                <th>Postulaciones</th>
                <th>Méritos pendientes</th>
                <th>Evaluaciones pendientes</th>
                <th>Resultados</th>
                <th>Plazas</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((r) => (
                <tr key={r.id_convocatoria}>
                  <td>
                    {r.numero}/{r.gestion}
                  </td>
                  <td>{r.estado}</td>
                  <td>{r.postulaciones}</td>
                  <td>{r.meritos.pendientes}</td>
                  <td>{r.evaluaciones.pendientes}</td>
                  <td>
                    {r.resultados.publicados
                      ? 'Publicados'
                      : `${r.resultados.calculados} calculados`}
                  </td>
                  <td>
                    {r.plazas.designadas}/{r.plazas.total}
                  </td>
                  <td>
                    <Link className="text-link" to={`/proceso/convocatorias/${r.id_convocatoria}`}>
                      Consultar avance
                    </Link>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <Pagination pagina={page} ultimaPagina={last} onCambiarPagina={setPage} />
      </section>
    </main>
  );
};

const ProcesoDetallePage = () => {
  const { id } = useParams();
  const [row, setRow] = useState<ProcesoConvocatoria | null>(null);
  const [error, setError] = useState('');
  useEffect(() => {
    if (id)
      void detalleProceso(Number(id))
        .then(setRow)
        .catch((e: unknown) =>
          setError(e instanceof Error ? e.message : 'No se cargó el detalle.'),
        );
  }, [id]);
  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex justify-between gap-4">
          <h1 className="page-heading">
            Avance de convocatoria {row ? `${row.numero}/${row.gestion}` : ''}
          </h1>
          <Link className="secondary-button" to="/proceso">
            Volver
          </Link>
        </header>
        {error && <p className="feedback-error">{error}</p>}
        {row && (
          <>
            <p className="mt-4">
              Estado: {row.estado} · Postulaciones: {row.postulaciones} · Requisitos revisados:{' '}
              {Object.values(row.requisitos?.por_estado ?? {}).reduce((a, b) => a + b, 0)} ·
              Pendientes: {row.pendientes.join(', ') || 'Ninguna'}
            </p>
            <h2 className="section-heading mt-6">Avance por oferta</h2>
            <div className="mt-3 overflow-x-auto">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>Oferta</th>
                    <th>Postulaciones</th>
                    <th>Méritos</th>
                    <th>Evaluaciones</th>
                    <th>Resultados</th>
                    <th>Designaciones</th>
                    <th>Pendientes</th>
                  </tr>
                </thead>
                <tbody>
                  {row.ofertas?.map((o) => (
                    <tr key={o.id_oferta}>
                      <td>{o.id_oferta}</td>
                      <td>{o.postulaciones}</td>
                      <td>{o.meritos_registrados}</td>
                      <td>{o.evaluaciones_completas}</td>
                      <td>{o.resultados_calculados}</td>
                      <td>
                        {o.designaciones}/{o.plazas}
                      </td>
                      <td>{o.pendientes.join(', ') || 'Ninguna'}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </>
        )}
      </section>
    </main>
  );
};

const AuditoriasPage = () => {
  const [page, setPage] = useState(1);
  const [data, setData] = useState<Paginated<AuditoriaCalificacion> | null>(null);
  const [error, setError] = useState('');
  const [convocatoria, setConvocatoria] = useState('');
  const [postulacion, setPostulacion] = useState('');
  useEffect(() => {
    void listarAuditorias(page, { convocatoria, postulacion })
      .then(setData)
      .catch((e: unknown) =>
        setError(e instanceof Error ? e.message : 'No se cargó la auditoría.'),
      );
  }, [page, convocatoria, postulacion]);
  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <h1 className="page-heading">Auditoría de calificaciones</h1>
        {error && <p className="feedback-error">{error}</p>}
        <div className="content-section grid gap-4 sm:grid-cols-2">
          <label className="form-label">
            Convocatoria
            <input
              className="form-input mt-1"
              inputMode="numeric"
              onChange={(event) => {
                setPage(1);
                setConvocatoria(event.target.value);
              }}
              value={convocatoria}
            />
          </label>
          <label className="form-label">
            Postulación
            <input
              className="form-input mt-1"
              inputMode="numeric"
              onChange={(event) => {
                setPage(1);
                setPostulacion(event.target.value);
              }}
              value={postulacion}
            />
          </label>
        </div>
        <div className="mt-5 overflow-x-auto">
          <table className="data-table">
            <thead>
              <tr>
                <th>Fecha</th>
                <th>Postulante</th>
                <th>Evaluación</th>
                <th>Anterior</th>
                <th>Nuevo</th>
                <th>Responsable</th>
                <th>Detalle</th>
              </tr>
            </thead>
            <tbody>
              {data?.data.map((r) => (
                <tr key={r.id_auditoria}>
                  <td>{r.fecha}</td>
                  <td>{r.postulante}</td>
                  <td>{r.id_evaluacion}</td>
                  <td>{r.valor_anterior}</td>
                  <td>{r.valor_nuevo}</td>
                  <td>{r.usuario}</td>
                  <td>
                    <Link className="text-link" to={`/auditoria-calificaciones/${r.id_auditoria}`}>
                      Consultar detalle
                    </Link>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        {data && (
          <Pagination pagina={page} ultimaPagina={data.last_page} onCambiarPagina={setPage} />
        )}
      </section>
    </main>
  );
};

const AuditoriaDetallePage = () => {
  const { id } = useParams();
  const [row, setRow] = useState<AuditoriaCalificacion | null>(null);
  const [error, setError] = useState('');
  useEffect(() => {
    if (id)
      void detalleAuditoria(Number(id))
        .then(setRow)
        .catch((e: unknown) =>
          setError(e instanceof Error ? e.message : 'No se cargó la auditoría.'),
        );
  }, [id]);
  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex justify-between gap-4">
          <h1 className="page-heading">Detalle de auditoría</h1>
          <Link className="secondary-button" to="/auditoria-calificaciones">
            Volver
          </Link>
        </header>
        {error && <p className="feedback-error">{error}</p>}
        {row && (
          <dl className="mt-5 grid gap-3">
            <dt>Evaluación</dt>
            <dd>{row.id_evaluacion}</dd>
            <dt>Postulante</dt>
            <dd>{row.postulante}</dd>
            <dt>Valor anterior</dt>
            <dd>{row.valor_anterior}</dd>
            <dt>Valor nuevo</dt>
            <dd>{row.valor_nuevo}</dd>
            <dt>Justificación</dt>
            <dd>{row.justificacion}</dd>
            <dt>Fecha y hora</dt>
            <dd>{row.fecha}</dd>
            <dt>Responsable</dt>
            <dd>{row.usuario}</dd>
          </dl>
        )}
      </section>
    </main>
  );
};

export { AuditoriasPage, AuditoriaDetallePage, ProcesoDetallePage, ProcesoPage };
