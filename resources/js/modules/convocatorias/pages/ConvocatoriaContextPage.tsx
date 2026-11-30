import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Pagination } from '../../../components/Pagination';
import { listarConvocatorias } from '../services/convocatoriasService';
import { obtenerPermisosConvocatoria } from '../services/convocatoriasService';
import type { Convocatoria, PermisosConvocatoria } from '../types';

const ConvocatoriaContextPage = ({ destino }: { destino: 'ofertas' | 'requisitos' }) => {
  const [rows, setRows] = useState<Convocatoria[]>([]);
  const [permisos, setPermisos] = useState<PermisosConvocatoria | null>(null);
  const [pagina, setPagina] = useState(1);
  const [ultima, setUltima] = useState(1);
  const [error, setError] = useState('');
  useEffect(() => {
    void Promise.all([obtenerPermisosConvocatoria(), listarConvocatorias(pagina)])
      .then(([p, result]) => {
        setPermisos(p);
        setRows(result.data);
        setUltima(result.last_page);
      })
      .catch((cause: unknown) =>
        setError(
          cause instanceof Error ? cause.message : 'No fue posible consultar convocatorias.',
        ),
      );
  }, [pagina]);
  return (
    <main className="page-surface">
      <section className="w-full card-surface rounded-3xl p-7">
        <h1 className="page-heading">
          {destino === 'ofertas' ? 'Ofertas por convocatoria' : 'Requisitos por convocatoria'}
        </h1>
        <p className="page-description">Seleccione una convocatoria para abrir su configuración.</p>
        {error && (
          <p className="feedback-error mt-4" role="alert">
            {error}
          </p>
        )}
        <div className="mt-5 overflow-x-auto">
          <table className="data-table">
            <thead>
              <tr>
                <th>Convocatoria</th>
                <th>Gestión</th>
                <th>Estado</th>
                <th>Acción</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((item) => (
                <tr key={item.id_convocatoria}>
                  <td>{item.numero}</td>
                  <td>{item.gestion}</td>
                  <td>{item.estado ?? 'No publicada'}</td>
                  <td>
                    {(permisos?.listar || permisos?.registrar || permisos?.editar) && (
                      <Link
                        className="text-link"
                        to={
                          destino === 'ofertas'
                            ? `/convocatorias/${item.id_convocatoria}/ofertas`
                            : `/convocatorias/${item.id_convocatoria}/requisitos`
                        }
                      >
                        Abrir
                      </Link>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <Pagination pagina={pagina} ultimaPagina={ultima} onCambiarPagina={setPagina} />
      </section>
    </main>
  );
};

export { ConvocatoriaContextPage };
