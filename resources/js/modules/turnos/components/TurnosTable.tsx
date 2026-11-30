import { Link } from 'react-router-dom';
import { Pagination } from '../../../components/Pagination';
import type { Turno } from '../types';

interface TurnosTableProps {
  turnos: Turno[];
  pagina: number;
  ultimaPagina: number;
  puedeConsultar: boolean;
  puedeEditar: boolean;
  onCambiarPagina: (pagina: number) => void;
}

const TurnosTable = ({
  turnos,
  pagina,
  ultimaPagina,
  puedeConsultar,
  puedeEditar,
  onCambiarPagina,
}: TurnosTableProps) => (
  <div className="mt-6">
    {turnos.length === 0 ? (
      <p className="rounded-xl bg-slate-100 p-5 text-slate-700 dark:bg-slate-800 dark:text-slate-200">
        No hay turnos registrados.
      </p>
    ) : (
      <div className="overflow-x-auto">
        <table className="data-table">
          <thead>
            <tr>
              <th>Horario</th>
              <th>Aula</th>
              <th>Ofertas</th>
              <th>Designaciones</th>
              {(puedeConsultar || puedeEditar) && <th>Acciones</th>}
            </tr>
          </thead>
          <tbody>
            {turnos.map((turno) => (
              <tr key={turno.id_turno}>
                <td>
                  {turno.hora_inicio}–{turno.hora_fin}
                </td>
                <td>{turno.aula}</td>
                <td>{turno.cantidad_ofertas}</td>
                <td>{turno.cantidad_designaciones}</td>
                {(puedeConsultar || puedeEditar) && (
                  <td>
                    <div className="flex gap-3">
                      {puedeConsultar && (
                        <Link className="text-link" to={`/turnos/${turno.id_turno}`}>
                          Consultar
                        </Link>
                      )}
                      {puedeEditar && turno.editable && (
                        <Link className="text-link" to={`/turnos/${turno.id_turno}/editar`}>
                          Editar
                        </Link>
                      )}
                    </div>
                  </td>
                )}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    )}
    <Pagination pagina={pagina} ultimaPagina={ultimaPagina} onCambiarPagina={onCambiarPagina} />
  </div>
);

export { TurnosTable };
