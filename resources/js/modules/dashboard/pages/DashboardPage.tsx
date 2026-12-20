import { useEffect, useState } from 'react';
import { Link, useOutletContext } from 'react-router-dom';
import { Pagination } from '../../../components/Pagination';
import type { AuthUser } from '../../../features/auth';
import { consultarDashboard } from '../services/dashboardService';
import type { DashboardData } from '../types';

interface ContextoNavegacion {
  usuario: AuthUser | null;
  cargandoUsuario: boolean;
}

const DashboardPage = () => {
  const { usuario, cargandoUsuario } = useOutletContext<ContextoNavegacion>();
  const [dashboard, setDashboard] = useState<DashboardData | null>(null);
  const [convocatoria, setConvocatoria] = useState('');
  const [tipo, setTipo] = useState('');
  const [oferta, setOferta] = useState('');
  const [paginaOfertas, setPaginaOfertas] = useState(1);
  const [cargando, setCargando] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    let activo = true;
    setCargando(true);
    setError('');
    void consultarDashboard({ convocatoria, tipo, oferta })
      .then((data) => {
        if (activo) setDashboard(data);
      })
      .catch((cause: unknown) => {
        if (activo) {
          setError(cause instanceof Error ? cause.message : 'No se pudo cargar el resumen.');
        }
      })
      .finally(() => {
        if (activo) setCargando(false);
      });
    return () => {
      activo = false;
    };
  }, [convocatoria, tipo, oferta]);

  const opcionesOferta = dashboard?.opciones.ofertas ?? [];
  const ofertas = dashboard?.ofertas ?? [];
  const ultimaPagina = Math.max(1, Math.ceil(ofertas.length / 5));
  const ofertasPagina = ofertas.slice((paginaOfertas - 1) * 5, paginaOfertas * 5);
  const metricasResumen = [
    ['Ofertas', dashboard?.indicadores.ofertas],
    ['Plazas disponibles', dashboard?.indicadores.plazas],
    ['Postulantes únicos', dashboard?.indicadores.postulantes_unicos],
    ['Postulaciones', dashboard?.indicadores.postulaciones],
    ['Habilitados', dashboard?.indicadores.habilitados],
    ['Rechazados', dashboard?.indicadores.rechazados],
  ] as const;

  if (cargandoUsuario) {
    return (
      <main className="page-surface">
        <p className="text-secondary" role="status">
          Cargando inicio…
        </p>
      </main>
    );
  }

  return (
    <main className="page-surface space-y-6">
      <header className="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h1 className="page-heading">Inicio</h1>
          <p className="page-description">
            Bienvenido, {usuario?.persona.nombres} {usuario?.persona.apellidos}.
            {usuario?.rol ? ` Sesión: ${usuario.rol}.` : ''}
          </p>
        </div>
      </header>

      {usuario && (
        <section aria-label="Cuenta autenticada" className="card-surface rounded-2xl px-5 py-4">
          <dl className="grid gap-3 text-sm sm:grid-cols-3">
            <div>
              <dt className="text-secondary">Usuario</dt>
              <dd className="font-medium">{usuario.nombre_usuario}</dd>
            </div>
            <div>
              <dt className="text-secondary">Correo</dt>
              <dd className="font-medium">{usuario.correo_acceso}</dd>
            </div>
            <div>
              <dt className="text-secondary">Rol</dt>
              <dd className="font-medium">{usuario.rol}</dd>
            </div>
          </dl>
        </section>
      )}

      {error && (
        <p className="feedback-error" role="alert">
          {error}
        </p>
      )}

      {dashboard && Object.values(dashboard.secciones).some(Boolean) && (
        <section
          aria-label="Filtros del resumen"
          className="content-section mt-0 grid gap-4 md:grid-cols-3"
        >
          <label>
            <span className="field-label">Convocatoria</span>
            <select
              className="field-input"
              onChange={(event) => {
                setConvocatoria(event.target.value);
                setOferta('');
                setPaginaOfertas(1);
              }}
              value={convocatoria}
            >
              <option value="">Todas</option>
              {dashboard.opciones.convocatorias.map((item) => (
                <option key={item.id_convocatoria} value={item.id_convocatoria}>
                  {item.numero}/{item.gestion}
                </option>
              ))}
            </select>
          </label>
          <label>
            <span className="field-label">Tipo de auxiliatura</span>
            <select
              className="field-input"
              onChange={(event) => {
                setTipo(event.target.value);
                setOferta('');
                setPaginaOfertas(1);
              }}
              value={tipo}
            >
              <option value="">Todos</option>
              <option value="Catedra">Cátedra</option>
              <option value="Sala de Computo">Sala de Cómputo</option>
            </select>
          </label>
          <label>
            <span className="field-label">Oferta</span>
            <select
              className="field-input"
              onChange={(event) => {
                setOferta(event.target.value);
                setPaginaOfertas(1);
              }}
              value={oferta}
            >
              <option value="">Todas</option>
              {opcionesOferta.map((item) => (
                <option key={item.id_oferta} value={item.id_oferta}>
                  {item.tipo}: {item.nombre ?? `Oferta ${item.id_oferta}`}
                </option>
              ))}
            </select>
          </label>
        </section>
      )}

      {cargando && (
        <p className="text-secondary" role="status">
          Cargando indicadores…
        </p>
      )}

      {!cargando && !error && dashboard && (
        <>
          {dashboard.secciones.resumen && (
            <section aria-labelledby="dashboard-resumen" className="space-y-4">
              <div className="flex items-center justify-between gap-3">
                <h2 className="section-heading" id="dashboard-resumen">
                  Resumen general
                </h2>
                <Link className="text-link text-sm" to="/reportes">
                  Ver reportes
                </Link>
              </div>
              <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                {metricasResumen.map(([titulo, valor]) => (
                  <article className="card-surface rounded-2xl p-5" key={titulo}>
                    <p className="text-sm text-secondary">{titulo}</p>
                    <p className="mt-2 text-3xl font-semibold" aria-live="polite">
                      {valor ?? 0}
                    </p>
                  </article>
                ))}
              </div>
              <div className="grid gap-6 xl:grid-cols-2">
                <section className="content-section mt-0">
                  <h3 className="section-heading">Postulaciones por estado</h3>
                  {dashboard.postulaciones_por_estado.length === 0 ? (
                    <p className="mt-3 text-sm text-secondary">
                      No hay postulaciones para estos filtros.
                    </p>
                  ) : (
                    <div className="mt-3 overflow-x-auto">
                      <table className="data-table">
                        <thead>
                          <tr>
                            <th>Estado</th>
                            <th className="text-right">Cantidad</th>
                          </tr>
                        </thead>
                        <tbody>
                          {dashboard.postulaciones_por_estado.map((item) => (
                            <tr key={item.estado}>
                              <td>{item.estado}</td>
                              <td className="text-right">{item.cantidad}</td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  )}
                </section>
                <section className="content-section mt-0">
                  <h3 className="section-heading">Distribución por tipo</h3>
                  {dashboard.por_tipo.length === 0 ? (
                    <p className="mt-3 text-sm text-secondary">
                      No hay ofertas para estos filtros.
                    </p>
                  ) : (
                    <div className="mt-3 overflow-x-auto">
                      <table className="data-table">
                        <thead>
                          <tr>
                            <th>Tipo</th>
                            <th>Ofertas</th>
                            <th>Plazas</th>
                            <th>Postulaciones</th>
                          </tr>
                        </thead>
                        <tbody>
                          {dashboard.por_tipo.map((item) => (
                            <tr key={item.tipo}>
                              <td>{item.tipo === 'Catedra' ? 'Cátedra' : 'Sala de Cómputo'}</td>
                              <td>{item.ofertas}</td>
                              <td>{item.plazas}</td>
                              <td>{item.postulaciones}</td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  )}
                </section>
              </div>
              <section className="content-section mt-0">
                <h3 className="section-heading">Ofertas</h3>
                {ofertas.length === 0 ? (
                  <p className="mt-3 text-sm text-secondary">No hay ofertas para mostrar.</p>
                ) : (
                  <>
                    <div className="mt-3 overflow-x-auto">
                      <table className="data-table">
                        <thead>
                          <tr>
                            <th>Oferta</th>
                            <th>Tipo</th>
                            <th>Plazas</th>
                            <th>Postulaciones</th>
                            <th>Habilitados</th>
                          </tr>
                        </thead>
                        <tbody>
                          {ofertasPagina.map((item) => (
                            <tr key={item.id_oferta}>
                              <td>{item.nombre}</td>
                              <td>{item.tipo}</td>
                              <td>{item.plazas}</td>
                              <td>{item.postulaciones}</td>
                              <td>{item.habilitados}</td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                    {ofertas.length > 5 && (
                      <Pagination
                        pagina={paginaOfertas}
                        ultimaPagina={ultimaPagina}
                        onCambiarPagina={setPaginaOfertas}
                      />
                    )}
                  </>
                )}
              </section>
            </section>
          )}

          {dashboard.secciones.proceso && dashboard.proceso && (
            <section aria-labelledby="dashboard-proceso" className="space-y-4">
              <div className="flex items-center justify-between gap-3">
                <h2 className="section-heading" id="dashboard-proceso">
                  Avance del proceso
                </h2>
                <Link className="text-link text-sm" to="/proceso">
                  Ver seguimiento
                </Link>
              </div>
              <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {(
                  [
                    ['Requisitos revisados', dashboard.proceso.requisitos?.revisados ?? 0],
                    ['Requisitos pendientes', dashboard.proceso.requisitos?.pendientes ?? 0],
                    ['Méritos pendientes', dashboard.proceso.meritos?.pendientes ?? 0],
                    ['Evaluaciones pendientes', dashboard.proceso.evaluaciones?.pendientes ?? 0],
                    ['Resultados calculados', dashboard.proceso.resultados?.calculados ?? 0],
                  ] as const
                ).map(([titulo, valor]) => (
                  <article className="card-surface rounded-2xl p-5" key={titulo}>
                    <p className="text-sm text-secondary">{titulo}</p>
                    <p className="mt-2 text-3xl font-semibold">{valor}</p>
                  </article>
                ))}
              </div>
              <p className="text-sm text-secondary">
                Los pendientes de evaluación se muestran como cantidad pendiente; no se contabilizan
                como calificaciones de cero.
              </p>
            </section>
          )}

          {(dashboard.secciones.evaluaciones ||
            dashboard.secciones.resultados ||
            dashboard.secciones.designaciones) && (
            <section aria-labelledby="dashboard-operaciones" className="space-y-4">
              <h2 className="section-heading" id="dashboard-operaciones">
                Evaluaciones y resultados
              </h2>
              <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {dashboard.secciones.evaluaciones && (
                  <>
                    <Indicador
                      titulo="Calificaciones registradas"
                      valor={dashboard.evaluaciones.registradas ?? 0}
                    />
                    <Indicador
                      titulo="Evaluaciones pendientes"
                      valor={dashboard.evaluaciones.pendientes ?? 0}
                    />
                  </>
                )}
                {dashboard.secciones.resultados && (
                  <>
                    <Indicador
                      titulo="Resultados calculados"
                      valor={dashboard.resultados.calculados ?? 0}
                    />
                    <Indicador
                      titulo="Convocatorias con resultados publicados"
                      valor={dashboard.resultados.publicados ?? 0}
                    />
                  </>
                )}
                {dashboard.secciones.designaciones && (
                  <>
                    <Indicador
                      titulo="Plazas cubiertas"
                      valor={dashboard.designaciones.cubiertas ?? 0}
                    />
                    <Indicador
                      titulo="Plazas vacantes"
                      valor={dashboard.designaciones.vacantes ?? 0}
                    />
                  </>
                )}
              </div>
            </section>
          )}

          {!Object.values(dashboard.secciones).some(Boolean) && (
            <p className="feedback-warning">
              No hay indicadores disponibles para los privilegios de esta cuenta.
            </p>
          )}

          {Object.values(dashboard.secciones).some(Boolean) &&
            !dashboard.secciones.resumen &&
            dashboard.ofertas.length === 0 &&
            (dashboard.secciones.proceso ||
              dashboard.secciones.resultados ||
              dashboard.secciones.designaciones) && (
              <p className="text-sm text-secondary">
                No hay datos para la convocatoria y los filtros seleccionados.
              </p>
            )}
        </>
      )}
    </main>
  );
};

const Indicador = ({ titulo, valor }: { titulo: string; valor: number }) => (
  <article className="card-surface rounded-2xl p-5">
    <p className="text-sm text-secondary">{titulo}</p>
    <p className="mt-2 text-3xl font-semibold">{valor}</p>
  </article>
);

export { DashboardPage };
