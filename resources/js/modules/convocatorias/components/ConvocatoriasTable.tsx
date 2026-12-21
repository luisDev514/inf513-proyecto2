import { Link } from 'react-router-dom';
import { Pagination } from '../../../components/Pagination';
import type { Convocatoria } from '../types';

interface ConvocatoriasTableProps {
  convocatorias: Convocatoria[];
  pagina: number;
  ultimaPagina: number;
  puedeConsultar: boolean;
  puedeEditar: boolean;
  puedeRegistrar: boolean;
  onCambiarPagina: (pagina: number) => void;
}

const ConvocatoriasTable = ({
  convocatorias,
  pagina,
  ultimaPagina,
  puedeConsultar,
  puedeEditar,
  puedeRegistrar,
  onCambiarPagina,
}: ConvocatoriasTableProps) => (
  <section className="mt-6 overflow-x-auto">
    <h2 className="mb-3 text-lg font-semibold">Convocatorias registradas</h2>
    {convocatorias.length === 0 ? (
      <p className="text-sm text-slate-600">No hay convocatorias registradas.</p>
    ) : (
      <table className="data-table">
        <thead>
          <tr>
            <th className="p-3">Número</th>
            <th className="p-3">Gestión</th>
            <th className="p-3">Estado</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          {convocatorias.map((convocatoria) => (
            <tr key={convocatoria.id_convocatoria}>
              <td>{convocatoria.numero}</td>
              <td>{convocatoria.gestion}</td>
              <td>{convocatoria.estado ?? 'No publicada'}</td>
              <td>
                {puedeConsultar && (
                  <Link className="text-link" to={`/convocatorias/${convocatoria.id_convocatoria}`}>
                    Consultar detalle
                  </Link>
                )}
                {puedeEditar &&
                  !['publicada', 'en evaluación', 'finalizada', 'cancelada'].includes(
                    (convocatoria.estado ?? '').toLocaleLowerCase(),
                  ) && (
                    <Link
                      className="text-link ml-3"
                      to={`/convocatorias/${convocatoria.id_convocatoria}/editar`}
                    >
                      Editar
                    </Link>
                  )}
                {puedeRegistrar &&
                  !['publicada', 'en evaluación', 'finalizada', 'cancelada'].includes(
                    (convocatoria.estado ?? '').toLocaleLowerCase(),
                  ) && (
                    <Link
                      className="text-link ml-3"
                      to={`/convocatorias/${convocatoria.id_convocatoria}/ofertas/crear`}
                    >
                      Nueva oferta
                    </Link>
                  )}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    )}
    <Pagination pagina={pagina} ultimaPagina={ultimaPagina} onCambiarPagina={onCambiarPagina} />
  </section>
);

export { ConvocatoriasTable };
