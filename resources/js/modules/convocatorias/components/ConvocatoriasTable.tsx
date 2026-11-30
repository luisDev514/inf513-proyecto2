import { Link } from 'react-router-dom';
import type { Convocatoria } from '../types';

interface ConvocatoriasTableProps {
  convocatorias: Convocatoria[];
  pagina: number;
  ultimaPagina: number;
  puedeConsultar: boolean;
  onCambiarPagina: (pagina: number) => void;
}

const ConvocatoriasTable = ({
  convocatorias,
  pagina,
  ultimaPagina,
  puedeConsultar,
  onCambiarPagina,
}: ConvocatoriasTableProps) => (
  <section className="mt-6 overflow-x-auto">
    <h2 className="mb-3 text-lg font-semibold">Convocatorias registradas</h2>
    {convocatorias.length === 0 ? (
      <p className="text-sm text-slate-600">No hay convocatorias registradas.</p>
    ) : (
      <table className="w-full text-left text-sm">
        <thead>
          <tr>
            <th className="p-3">Número</th>
            <th className="p-3">Gestión</th>
            <th className="p-3">Estado</th>
            <th className="p-3">Acción</th>
          </tr>
        </thead>
        <tbody>
          {convocatorias.map((convocatoria) => (
            <tr className="border-t" key={convocatoria.id_convocatoria}>
              <td className="p-3">{convocatoria.numero}</td>
              <td className="p-3">{convocatoria.gestion}</td>
              <td className="p-3">{convocatoria.estado ?? '—'}</td>
              <td className="p-3">
                {puedeConsultar && (
                  <Link
                    className="text-blue-700 underline"
                    to={`/convocatorias/${convocatoria.id_convocatoria}`}
                  >
                    Consultar detalle
                  </Link>
                )}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    )}
    <div className="mt-4 flex gap-3">
      <button
        className="primary-button"
        disabled={pagina <= 1}
        onClick={() => onCambiarPagina(pagina - 1)}
        type="button"
      >
        Anterior
      </button>
      <span>
        Página {pagina} de {ultimaPagina}
      </span>
      <button
        className="primary-button"
        disabled={pagina >= ultimaPagina}
        onClick={() => onCambiarPagina(pagina + 1)}
        type="button"
      >
        Siguiente
      </button>
    </div>
  </section>
);

export { ConvocatoriasTable };
