import { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Pagination } from '../../../components/Pagination';
import { listarPostulacionesGestion } from '../services/postulacionesService';
import type { PostulacionGestion } from '../types';

const RevisionPostulacionesPage = () => {
  const navigate = useNavigate();
  const [rows, setRows] = useState<PostulacionGestion[]>([]);
  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);
  const [convocatoria, setConvocatoria] = useState('');
  const [oferta, setOferta] = useState('');
  const [estado, setEstado] = useState('');
  const [habilitacion, setHabilitacion] = useState('');
  const [error, setError] = useState('');

  useEffect(() => {
    let active = true;
    void listarPostulacionesGestion({ page, convocatoria, oferta, estado, habilitacion })
      .then((result) => {
        if (!active) return;
        setRows(result.data);
        setLastPage(result.last_page ?? 1);
        setError('');
      })
      .catch((cause: unknown) =>
        setError(cause instanceof Error ? cause.message : 'Error de consulta.'),
      );
    return () => {
      active = false;
    };
  }, [page, convocatoria, oferta, estado, habilitacion]);

  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex items-center justify-between gap-4">
          <h1 className="page-heading">Revisión de postulaciones</h1>
        </header>
        {error && (
          <p className="feedback-error" role="alert">
            {error}
          </p>
        )}
        <form
          className="content-section flex flex-wrap items-end gap-3"
          onSubmit={(event) => {
            event.preventDefault();
            setPage(1);
          }}
        >
          <label className="field-label">
            Convocatoria
            <input
              className="field-input"
              value={convocatoria}
              onChange={(event) => setConvocatoria(event.target.value)}
            />
          </label>
          <label className="field-label">
            Oferta
            <input
              className="field-input"
              value={oferta}
              onChange={(event) => setOferta(event.target.value)}
            />
          </label>
          <label className="field-label">
            Estado de requisitos
            <select
              className="field-input"
              value={estado}
              onChange={(event) => setEstado(event.target.value)}
            >
              <option value="">Todos</option>
              <option>Pendiente</option>
              <option>Observado</option>
              <option>Cumplido</option>
            </select>
          </label>
          <label className="field-label">
            Habilitación
            <select
              className="field-input"
              value={habilitacion}
              onChange={(event) => setHabilitacion(event.target.value)}
            >
              <option value="">Todas</option>
              <option>Habilitado</option>
              <option>Rechazado</option>
            </select>
          </label>
          <button className="primary-button" type="submit">
            Filtrar
          </button>
        </form>
        <div className="mt-4 overflow-x-auto">
          <table className="data-table">
            <thead>
              <tr>
                <th>Postulante</th>
                <th>Convocatoria</th>
                <th>Oferta</th>
                <th>Requisitos</th>
                <th>Habilitación</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((row) => (
                <tr className="border-t border-line-default" key={row.id_postulacion}>
                  <td className="p-3">{row.postulante}</td>
                  <td className="p-3">
                    {row.convocatoria.numero} / {row.convocatoria.gestion}
                  </td>
                  <td className="p-3">{row.oferta.descripcion ?? '—'}</td>
                  <td className="p-3">{row.estado_requisitos}</td>
                  <td className="p-3">{row.estado_habilitacion ?? 'Pendiente'}</td>
                  <td className="p-3">
                    <button
                      className="text-link"
                      onClick={() => navigate(`/postulaciones/gestion/${row.id_postulacion}`)}
                      type="button"
                    >
                      Revisar expediente
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
          {rows.length === 0 && (
            <p className="mt-4 text-sm text-secondary">No hay postulaciones para mostrar.</p>
          )}
        </div>
        <Pagination pagina={page} ultimaPagina={lastPage} onCambiarPagina={setPage} />
        <Link className="sr-only" to="/mis-postulaciones">
          Mis postulaciones
        </Link>
      </section>
    </main>
  );
};

export { RevisionPostulacionesPage };
