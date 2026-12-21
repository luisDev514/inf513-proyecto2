import { useEffect, useMemo, useState } from 'react';
import { zodResolver } from '@hookform/resolvers/zod';
import { useForm } from 'react-hook-form';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { z } from 'zod';
import { Pagination } from '../../components/Pagination';
import { apiClient } from '../../services/api';
import { ApiEndpoints, endpointConParametros } from '../../services/apiEndpoints';

interface CampoCatalogo {
  nombre: string;
  etiqueta: string;
  opciones?: Array<{ valor: string; etiqueta: string }>;
}

interface ConfiguracionCatalogo {
  titulo: string;
  campos: CampoCatalogo[];
}

const catalogos: Record<string, ConfiguracionCatalogo> = {
  materias: {
    titulo: 'Materias',
    campos: [
      { nombre: 'codigo', etiqueta: 'Código' },
      { nombre: 'nombre', etiqueta: 'Nombre' },
    ],
  },
  aulas: { titulo: 'Aulas', campos: [{ nombre: 'nombre', etiqueta: 'Nombre' }] },
  'tipos-laboratorio': {
    titulo: 'Tipos de laboratorio',
    campos: [{ nombre: 'nombre', etiqueta: 'Nombre' }],
  },
  'tipos-documentales': {
    titulo: 'Tipos documentales',
    campos: [
      { nombre: 'nombre', etiqueta: 'Nombre' },
      { nombre: 'descripcion', etiqueta: 'Descripción' },
    ],
  },
  requisitos: {
    titulo: 'Catálogo de requisitos',
    campos: [
      { nombre: 'nombre', etiqueta: 'Nombre' },
      { nombre: 'descripcion', etiqueta: 'Descripción' },
      {
        nombre: 'tipo_aplicacion',
        etiqueta: 'Tipo de aplicación',
        opciones: [
          { valor: 'General', etiqueta: 'General — aplica a todas las ofertas' },
          { valor: 'Cátedra', etiqueta: 'Cátedra — aplica a ofertas de Cátedra' },
          {
            valor: 'Sala de Cómputo',
            etiqueta: 'Sala de Cómputo — aplica a ofertas de Sala de Cómputo',
          },
        ],
      },
      {
        nombre: 'tipo_acreditacion',
        etiqueta: 'Tipo de acreditación',
        opciones: [
          { valor: 'Interna', etiqueta: 'Interna' },
          { valor: 'Documental', etiqueta: 'Documental' },
          { valor: 'Externa', etiqueta: 'Externa' },
        ],
      },
    ],
  },
} as const;
type Slug = keyof typeof catalogos;
type RecordData = Record<string, string | number | null>;
interface Paginated {
  data: RecordData[];
  current_page: number;
  last_page: number;
}
interface CatalogPermission {
  listar: boolean;
  registrar: boolean;
  editar: boolean;
}

const CatalogosPage = ({ modo = 'list' }: { modo?: 'list' | 'create' | 'edit' | 'view' }) => {
  const { catalogo = '', id } = useParams();
  const slug = catalogo as Slug;
  const config = catalogos[slug];
  const navigate = useNavigate();
  const [rows, setRows] = useState<Paginated | null>(null);
  const [pagina, setPagina] = useState(1);
  const [error, setError] = useState('');
  const [guardando, setGuardando] = useState(false);
  const [permisos, setPermisos] = useState<Record<string, CatalogPermission> | null>(null);
  const schema = useMemo(() => z.record(z.string(), z.string()), []);
  const { register, handleSubmit, reset } = useForm<Record<string, string>>({
    resolver: zodResolver(schema),
    defaultValues: {},
  });
  const endpoint = config ? endpointConParametros(ApiEndpoints.CATALOGOS, { catalogo: slug }) : '';

  useEffect(() => {
    void apiClient
      .get<{ data: Record<string, CatalogPermission> }>(ApiEndpoints.CATALOGOS_PERMISOS)
      .then(({ data }) => setPermisos(data.data))
      .catch((cause: unknown) =>
        setError(cause instanceof Error ? cause.message : 'No fue posible cargar privilegios.'),
      );
    if (!config) {
      setError('Catálogo no disponible.');
      return;
    }
    if (modo === 'create') {
      reset(Object.fromEntries(config.campos.map((field) => [field.nombre, ''])));
      setError('');
    } else if (modo === 'list') {
      void apiClient
        .get<Paginated>(endpoint, { params: { page: pagina } })
        .then(({ data }) => setRows(data))
        .catch((cause: unknown) =>
          setError(cause instanceof Error ? cause.message : 'No fue posible cargar el catálogo.'),
        );
    } else if ((modo === 'edit' || modo === 'view') && id) {
      void apiClient
        .get<{ data: RecordData }>(`${endpoint}/${id}`)
        .then(({ data }) =>
          reset(
            Object.fromEntries(
              config.campos.map((field) => [field.nombre, String(data.data[field.nombre] ?? '')]),
            ),
          ),
        )
        .catch((cause: unknown) =>
          setError(
            cause instanceof Error ? cause.message : 'No fue posible consultar el registro.',
          ),
        );
    }
  }, [config, endpoint, id, modo, pagina, reset]);

  const guardar = async (values: Record<string, string>): Promise<void> => {
    setGuardando(true);
    setError('');
    try {
      if (modo === 'create') await apiClient.post(endpoint, values);
      else if (id) await apiClient.put(`${endpoint}/${id}`, values);
      navigate(`/catalogos/${slug}`);
    } catch (cause: unknown) {
      setError(cause instanceof Error ? cause.message : 'No fue posible guardar el registro.');
    } finally {
      setGuardando(false);
    }
  };
  const puedeGuardar = modo === 'create' ? permisos?.[slug]?.registrar : permisos?.[slug]?.editar;
  if (!config)
    return (
      <main className="page-surface">
        <p className="feedback-error">Catálogo no disponible.</p>
      </main>
    );
  return (
    <main className="page-surface">
      <section className="w-full card-surface rounded-3xl p-7">
        <header className="flex items-center justify-between">
          <div>
            <h1 className="page-heading">
              {modo === 'list'
                ? config.titulo
                : modo === 'create'
                  ? `Nuevo: ${config.titulo}`
                  : modo === 'edit'
                    ? `Editar: ${config.titulo}`
                    : `Consultar: ${config.titulo}`}
            </h1>
          </div>
          {modo === 'list' && permisos?.[slug]?.registrar && (
            <Link className="primary-button" to={`/catalogos/${slug}/crear`}>
              Nuevo registro
            </Link>
          )}
        </header>
        {error && (
          <p className="feedback-error mt-4" role="alert">
            {error}
          </p>
        )}
        {modo === 'list' ? (
          !rows ? (
            <p className="mt-5">Cargando…</p>
          ) : (
            <>
              <div className="mt-5 overflow-x-auto">
                <table className="data-table">
                  <thead>
                    <tr>
                      {config.campos.map((field) => (
                        <th key={field.nombre}>{field.etiqueta}</th>
                      ))}
                      <th>Acciones</th>
                    </tr>
                  </thead>
                  <tbody>
                    {rows.data.map((record) => {
                      const recordId = Object.entries(record).find(([key]) =>
                        key.startsWith('id_'),
                      )?.[1];
                      return (
                        <tr key={String(recordId)}>
                          {config.campos.map((field) => (
                            <td key={field.nombre}>{record[field.nombre]}</td>
                          ))}
                          <td>
                            <Link className="text-link" to={`/catalogos/${slug}/${recordId}`}>
                              Consultar
                            </Link>
                            {permisos?.[slug]?.editar && (
                              <Link
                                className="text-link ml-3"
                                to={`/catalogos/${slug}/${recordId}/editar`}
                              >
                                Editar
                              </Link>
                            )}
                          </td>
                        </tr>
                      );
                    })}
                  </tbody>
                </table>
                {rows.data.length === 0 && <p className="mt-4 text-secondary">No hay registros.</p>}
              </div>
              <Pagination
                pagina={pagina}
                ultimaPagina={rows.last_page}
                onCambiarPagina={setPagina}
              />
            </>
          )
        ) : puedeGuardar || modo === 'view' ? (
          <form className="mt-5 max-w-xl space-y-4" onSubmit={handleSubmit(guardar)}>
            {config.campos.map((field) => (
              <label className="field-label block" key={field.nombre}>
                {field.etiqueta}
                {field.opciones ? (
                  <select
                    className="field-input"
                    disabled={modo === 'view'}
                    {...register(field.nombre)}
                  >
                    <option value="">Seleccione una opción</option>
                    {field.opciones.map((opcion) => (
                      <option key={opcion.valor} value={opcion.valor}>
                        {opcion.etiqueta}
                      </option>
                    ))}
                  </select>
                ) : (
                  <input
                    className="field-input"
                    disabled={modo === 'view'}
                    {...register(field.nombre)}
                  />
                )}
              </label>
            ))}
            <div className="flex gap-3">
              {modo !== 'view' && (
                <button className="primary-button" disabled={guardando} type="submit">
                  Guardar
                </button>
              )}
              <Link className="secondary-button" to={`/catalogos/${slug}`}>
                Cancelar
              </Link>
            </div>
          </form>
        ) : (
          <p className="mt-5 text-secondary">No tiene privilegios para esta operación.</p>
        )}
      </section>
    </main>
  );
};

export { CatalogosPage };
