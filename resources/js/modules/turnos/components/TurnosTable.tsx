import { Link } from 'react-router-dom';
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
        <table className="w-full border-collapse text-left text-sm">
          <thead>
            <tr className="border-b border-slate-200 dark:border-slate-700">
              <th className="p-3">Horario</th>
              <th className="p-3">Aula</th>
              <th className="p-3">Ofertas</th>
              <th className="p-3">Designaciones</th>
              {(puedeConsultar || puedeEditar) && <th className="p-3">Acciones</th>}
            </tr>
          </thead>
          <tbody>
            {turnos.map((turno) => (
              <tr className="border-b border-slate-100 dark:border-slate-800" key={turno.id_turno}>
                <td className="p-3">
                  {turno.hora_inicio}–{turno.hora_fin}
                </td>
                <td className="p-3">{turno.aula}</td>
                <td className="p-3">{turno.cantidad_ofertas}</td>
                <td className="p-3">{turno.cantidad_designaciones}</td>
                {(puedeConsultar || puedeEditar) && (
                  <td className="p-3">
                    <div className="flex gap-3">
                      {puedeConsultar && (
                        <Link className="text-blue-700 underline" to={`/turnos/${turno.id_turno}`}>
                          Consultar
                        </Link>
                      )}
                      {puedeEditar && turno.editable && (
                        <Link
                          className="text-blue-700 underline"
                          to={`/turnos/${turno.id_turno}/editar`}
                        >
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
    <div className="mt-5 flex items-center justify-between">
      <button
        className="secondary-button"
        disabled={pagina <= 1}
        onClick={() => onCambiarPagina(pagina - 1)}
        type="button"
      >
        Anterior
      </button>
      <span className="text-sm" aria-live="polite">
        Página {pagina} de {ultimaPagina}
      </span>
      <button
        className="secondary-button"
        disabled={pagina >= ultimaPagina}
        onClick={() => onCambiarPagina(pagina + 1)}
        type="button"
      >
        Siguiente
      </button>
    </div>
  </div>
);

export { TurnosTable };
