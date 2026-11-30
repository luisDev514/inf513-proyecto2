import { useCallback, useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { Pagination } from '../../components/Pagination';
import { apiClient } from '../../services/api';
import { ApiEndpoints, endpointConParametros } from '../../services/apiEndpoints';

interface Materia {
  id_materia: number;
  codigo: string | null;
  nombre: string | null;
}
interface Page<T> {
  data: T[];
  current_page: number;
  last_page: number;
}

const MateriasCarreraPage = () => {
  const { id } = useParams();
  const [materias, setMaterias] = useState<Materia[]>([]);
  const [disponibles, setDisponibles] = useState<Materia[]>([]);
  const [pagina, setPagina] = useState(1);
  const [ultimaPagina, setUltimaPagina] = useState(1);
  const [seleccion, setSeleccion] = useState('');
  const [error, setError] = useState('');
  const ruta = id ? endpointConParametros(ApiEndpoints.CARRERA_MATERIAS, { id }) : '';
  const cargar = useCallback(async () => {
    if (!id) return;
    try {
      const [asociadas, todas] = await Promise.all([
        apiClient.get<Page<Materia>>(ruta, { params: { page: pagina } }),
        apiClient.get<{ data: Materia[] }>(
          endpointConParametros(ApiEndpoints.CARRERA_MATERIAS_DISPONIBLES, { id }),
        ),
      ]);
      setMaterias(asociadas.data.data);
      setUltimaPagina(asociadas.data.last_page);
      setDisponibles(todas.data.data);
    } catch (cause: unknown) {
      setError(cause instanceof Error ? cause.message : 'No fue posible cargar las materias.');
    }
  }, [id, pagina, ruta]);
  useEffect(() => {
    void cargar();
  }, [cargar]);
  const asociar = async (): Promise<void> => {
    if (!seleccion || !id) return;
    try {
      await apiClient.post(ruta, { id_materia: Number(seleccion) });
      setPagina(1);
      await cargar();
    } catch (cause: unknown) {
      setError(cause instanceof Error ? cause.message : 'No fue posible asociar la materia.');
    }
  };
  const desasociar = async (materia: Materia): Promise<void> => {
    if (!id) return;
    try {
      await apiClient.delete(ruta, { data: { id_materia: materia.id_materia } });
      await cargar();
    } catch (cause: unknown) {
      setError(cause instanceof Error ? cause.message : 'No fue posible desasociar la materia.');
    }
  };
  const ids = new Set(materias.map((materia) => materia.id_materia));
  return (
    <main className="page-surface">
      <section className="w-full card-surface rounded-3xl p-7">
        <Link className="text-link" to="/carreras">
          Volver a carreras
        </Link>
        <h1 className="mt-4 text-2xl font-semibold">Materias asociadas a la carrera</h1>
        <div className="mt-5 flex max-w-xl items-end gap-3">
          <label className="field-label flex-1">
            Materia
            <select
              className="field-input"
              value={seleccion}
              onChange={(event) => setSeleccion(event.target.value)}
            >
              <option value="">Seleccione una materia</option>
              {disponibles
                .filter((item) => !ids.has(item.id_materia))
                .map((item) => (
                  <option key={item.id_materia} value={item.id_materia}>
                    {item.codigo ? `${item.codigo} — ` : ''}
                    {item.nombre}
                  </option>
                ))}
            </select>
          </label>
          <button className="primary-button" onClick={() => void asociar()} type="button">
            Asociar
          </button>
        </div>
        {error && (
          <p className="feedback-error mt-4" role="alert">
            {error}
          </p>
        )}
        <div className="mt-5 overflow-x-auto">
          <table className="data-table">
            <thead>
              <tr>
                <th>Materia</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody>
              {materias.map((materia) => (
                <tr key={materia.id_materia}>
                  <td>
                    {materia.codigo ? `${materia.codigo} — ` : ''}
                    {materia.nombre}
                  </td>
                  <td>
                    <button
                      className="text-link"
                      onClick={() => void desasociar(materia)}
                      type="button"
                    >
                      Desasociar
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <Pagination pagina={pagina} ultimaPagina={ultimaPagina} onCambiarPagina={setPagina} />
      </section>
    </main>
  );
};

export { MateriasCarreraPage };
