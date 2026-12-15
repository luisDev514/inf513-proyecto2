import { Link } from 'react-router-dom';
import type { DocenteGestionado } from '../types';

interface DocentesTableProps {
  docentes: DocenteGestionado[];
  puedeEditar: boolean;
}

const DocentesTable = ({ docentes, puedeEditar }: DocentesTableProps) => (
  <div className="mt-6 overflow-x-auto">
    <table className="data-table">
      <thead>
        <tr>
          <th>Documento</th>
          <th>Docente</th>
          <th>Correo</th>
          <th>Teléfono</th>
          <th>Cuenta de acceso</th>
          {puedeEditar && <th>Acciones</th>}
        </tr>
      </thead>
      <tbody>
        {docentes.map((docente) => (
          <tr className="border-t border-line-default" key={docente.id_persona}>
            <td className="p-3">{docente.numero_documento}</td>
            <td className="p-3">
              {docente.nombres} {docente.apellidos}
            </td>
            <td className="p-3">{docente.correo}</td>
            <td className="p-3">{docente.telefono}</td>
            <td className="p-3">{docente.tiene_cuenta ? 'Registrada' : 'Pendiente'}</td>
            {puedeEditar && (
              <td className="p-3">
                <Link className="text-link" to={`/usuarios/docentes/${docente.id_persona}/editar`}>
                  Editar
                </Link>
              </td>
            )}
          </tr>
        ))}
      </tbody>
    </table>
    {docentes.length === 0 && <p className="mt-4 text-sm">No hay docentes registrados.</p>}
  </div>
);

export { DocentesTable };
