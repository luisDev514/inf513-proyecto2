import { Link } from 'react-router-dom';
import type { OfertaDisponible } from '../types';

interface OfertasDisponiblesTableProps {
  ofertas: OfertaDisponible[];
}

const OfertasDisponiblesTable = ({ ofertas }: OfertasDisponiblesTableProps) => (
  <div className="mt-6 overflow-x-auto">
    <table className="data-table">
      <thead>
        <tr>
          <th>Convocatoria</th>
          <th>Tipo</th>
          <th>Oferta</th>
          <th>Plazas</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
        {ofertas.map((oferta) => (
          <tr key={oferta.id_oferta}>
            <td>
              {oferta.numero_convocatoria ?? '—'} / {oferta.gestion ?? '—'}
            </td>
            <td>{oferta.tipo}</td>
            <td>{oferta.descripcion ?? 'Sin descripción'}</td>
            <td>{oferta.cantidad_plazas}</td>
            <td>
              <Link className="text-link" to={`/postulaciones/ofertas/${oferta.id_oferta}`}>
                Ver detalle y postular
              </Link>
            </td>
          </tr>
        ))}
      </tbody>
    </table>
    {ofertas.length === 0 && (
      <p className="mt-4 text-sm text-secondary">
        No hay ofertas abiertas sin una postulación previa para esta cuenta.
      </p>
    )}
  </div>
);

export { OfertasDisponiblesTable };
