import { Link } from 'react-router-dom';
import { Pagination } from '../../../components/Pagination';
import type { PostulacionPropia } from '../types';

interface PostulacionesTableProps {
  postulaciones: PostulacionPropia[];
  pagina: number;
  ultimaPagina: number;
  onCambiarPagina: (pagina: number) => void;
}

const PostulacionesTable = ({
  postulaciones,
  pagina,
  ultimaPagina,
  onCambiarPagina,
}: PostulacionesTableProps) => (
  <>
    <div className="mt-6 overflow-x-auto">
      <table className="data-table min-w-[680px]">
        <thead>
          <tr>
            <th>Convocatoria</th>
            <th>Oferta</th>
            <th>Plazas</th>
            <th>Estado de habilitación</th>
            <th>Fecha de habilitación</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          {postulaciones.map((postulacion) => (
            <tr key={postulacion.id_postulacion}>
              <td>
                {postulacion.convocatoria.numero ?? '—'} / {postulacion.convocatoria.gestion ?? '—'}
              </td>
              <td>
                <span>{postulacion.oferta.tipo ?? 'Modalidad no definida'}</span>
                {(postulacion.oferta.materia || postulacion.oferta.tipo_laboratorio) && (
                  <span className="mt-1 block text-xs text-secondary">
                    {postulacion.oferta.materia || postulacion.oferta.tipo_laboratorio}
                  </span>
                )}
              </td>
              <td>{postulacion.oferta.cantidad_plazas ?? '—'}</td>
              <td>{postulacion.estado_habilitacion ?? 'Sin decisión registrada'}</td>
              <td>
                {postulacion.fecha_habilitacion
                  ? new Date(postulacion.fecha_habilitacion).toLocaleDateString()
                  : '—'}
              </td>
              <td>
                {postulacion.convocatoria.id_convocatoria && (
                  <Link
                    className="text-link"
                    to={`/mis-postulaciones/expediente/${postulacion.convocatoria.id_convocatoria}`}
                  >
                    Expediente digital
                  </Link>
                )}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
    <Pagination pagina={pagina} ultimaPagina={ultimaPagina} onCambiarPagina={onCambiarPagina} />
  </>
);

export { PostulacionesTable };
