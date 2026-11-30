import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { Pagination } from '../../components/Pagination';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { useForm } from 'react-hook-form';
import { apiClient } from '../../services/api';
import { ApiEndpoints, endpointConParametros } from '../../services/apiEndpoints';

interface Area {
  id_area_conocimiento: number;
  nombre: string;
}
interface PaginaAreas {
  data: Area[];
  current_page: number;
  last_page: number;
}
const esquemaArea = z.object({ nombre: z.string().trim().min(1, 'Ingrese el nombre.').max(150) });
type ValoresArea = z.infer<typeof esquemaArea>;

const AreasConocimientoPage = () => {
  const [pagina, setPagina] = useState(1);
  const [datos, setDatos] = useState<PaginaAreas | null>(null);
  const [permisos, setPermisos] = useState<{ registrar: boolean; editar: boolean } | null>(null);
  const [error, setError] = useState('');
  useEffect(() => {
    void apiClient
      .get<{ data: Record<string, { registrar: boolean; editar: boolean }> }>(
        ApiEndpoints.CATALOGOS_PERMISOS,
      )
      .then(({ data }) => setPermisos(data.data['areas-conocimiento']))
      .catch((cause: unknown) =>
        setError(cause instanceof Error ? cause.message : 'No fue posible consultar privilegios.'),
      );
    apiClient
      .get<PaginaAreas>(ApiEndpoints.AREAS_CONOCIMIENTO, { params: { page: pagina } })
      .then(({ data }) => setDatos(data))
      .catch((cause: unknown) =>
        setError(cause instanceof Error ? cause.message : 'No fue posible cargar el catálogo.'),
      );
  }, [pagina]);
  return (
    <main className="page-surface">
      <section className="w-full card-surface rounded-3xl p-7">
        <header className="flex items-center justify-between">
          <h1 className="text-2xl font-semibold">Áreas de conocimiento</h1>
          {permisos?.registrar && (
            <Link className="primary-button" to="/areas-conocimiento/crear">
              Nueva área
            </Link>
          )}
        </header>
        {error && <p className="feedback-error mt-4">{error}</p>}
        {!datos ? (
          <p className="mt-5">Cargando…</p>
        ) : (
          <>
            <div className="mt-5 overflow-x-auto">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>Área</th>
                    <th>Acciones</th>
                  </tr>
                </thead>
                <tbody>
                  {datos.data.map((area) => (
                    <tr key={area.id_area_conocimiento}>
                      <td>{area.nombre}</td>
                      <td>
                        <Link
                          className="text-link"
                          to={`/areas-conocimiento/${area.id_area_conocimiento}`}
                        >
                          Consultar
                        </Link>
                        {permisos?.editar && (
                          <Link
                            className="text-link ml-3"
                            to={`/areas-conocimiento/${area.id_area_conocimiento}/editar`}
                          >
                            Editar
                          </Link>
                        )}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
              {datos.data.length === 0 && (
                <p className="mt-3 text-secondary">No hay áreas registradas.</p>
              )}
            </div>
            <Pagination
              pagina={pagina}
              ultimaPagina={datos.last_page}
              onCambiarPagina={setPagina}
            />
          </>
        )}
      </section>
    </main>
  );
};

const AreaConocimientoFormPage = ({ modo }: { modo: 'create' | 'edit' | 'view' }) => {
  const { id } = useParams();
  const navigate = useNavigate();
  const [error, setError] = useState('');
  const [guardando, setGuardando] = useState(false);
  const {
    register,
    handleSubmit,
    reset,
    formState: { errors },
  } = useForm<ValoresArea>({ resolver: zodResolver(esquemaArea), defaultValues: { nombre: '' } });
  useEffect(() => {
    if (modo !== 'create' && id)
      void apiClient
        .get<{ data: Area }>(endpointConParametros(ApiEndpoints.AREA_CONOCIMIENTO, { id }))
        .then(({ data }) => reset({ nombre: data.data.nombre }))
        .catch((cause: unknown) =>
          setError(cause instanceof Error ? cause.message : 'No fue posible consultar el área.'),
        );
  }, [modo, id, reset]);
  const guardar = async (values: ValoresArea): Promise<void> => {
    setGuardando(true);
    setError('');
    try {
      const payload = { nombre: values.nombre };
      if (modo === 'create') await apiClient.post(ApiEndpoints.AREAS_CONOCIMIENTO, payload);
      else if (id)
        await apiClient.put(endpointConParametros(ApiEndpoints.AREA_CONOCIMIENTO, { id }), payload);
      navigate('/areas-conocimiento');
    } catch (cause: unknown) {
      setError(cause instanceof Error ? cause.message : 'No fue posible guardar el área.');
    } finally {
      setGuardando(false);
    }
  };
  return (
    <main className="page-surface">
      <section className="w-full card-surface rounded-3xl p-7">
        <Link className="text-link" to="/areas-conocimiento">
          Volver al catálogo
        </Link>
        <h1 className="mt-4 text-2xl font-semibold">
          {modo === 'create'
            ? 'Nueva área de conocimiento'
            : modo === 'view'
              ? 'Detalle del área de conocimiento'
              : 'Editar área de conocimiento'}
        </h1>
        <form className="mt-5 max-w-xl space-y-4" onSubmit={handleSubmit(guardar)}>
          <label className="field-label" htmlFor="nombre-area">
            Nombre
          </label>
          <input
            className="field-input"
            id="nombre-area"
            disabled={modo === 'view'}
            maxLength={150}
            {...register('nombre')}
          />
          {errors.nombre && <p className="field-error">{errors.nombre.message}</p>}
          {error && (
            <p className="feedback-error" role="alert">
              {error}
            </p>
          )}
          <div className="flex gap-3">
            {modo !== 'view' && (
              <button className="primary-button" disabled={guardando} type="submit">
                Guardar
              </button>
            )}
            <Link className="secondary-button" to="/areas-conocimiento">
              Cancelar
            </Link>
          </div>
        </form>
        <p className="mt-5 text-sm text-secondary">
          Las áreas utilizadas por ofertas se mantienen en el catálogo para preservar su integridad.
        </p>
      </section>
    </main>
  );
};

export { AreasConocimientoPage, AreaConocimientoFormPage };
