import type { Carrera } from '../types';
import { Link } from 'react-router-dom';

interface CarrerasTableProps {
  carreras: Carrera[];
  puedeEditar: boolean;
  onEditar: (carrera: Carrera) => void;
}

const CarrerasTable = ({ carreras, puedeEditar, onEditar }: CarrerasTableProps) => (
  <div className="mt-6 overflow-x-auto">
    <table className="data-table">
      <thead>
        <tr>
          <th>Código</th>
          <th>Carrera</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
        {carreras.map((carrera) => (
          <tr key={carrera.id_carrera}>
            <td>{carrera.codigo ?? '—'}</td>
            <td>{carrera.nombre}</td>
            <td>
              {puedeEditar && (
                <>
                  <button className="text-link" onClick={() => onEditar(carrera)} type="button">
                    Editar
                  </button>
                  <Link className="text-link ml-3" to={`/carreras/${carrera.id_carrera}/materias`}>
                    Materias
                  </Link>
                </>
              )}
            </td>
          </tr>
        ))}
      </tbody>
    </table>
    {carreras.length === 0 && (
      <p className="mt-4 text-sm text-secondary">No hay carreras registradas.</p>
    )}
  </div>
);

export { CarrerasTable };
