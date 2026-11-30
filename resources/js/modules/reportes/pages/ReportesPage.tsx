import { useEffect, useState } from 'react';
import { Pagination } from '../../../components/Pagination';
import { consultarReporte } from '../services/reportesService';
import type { ReporteCu8 } from '../types';

const ReportesPage = () => {
  const [reporte, setReporte] = useState<ReporteCu8 | null>(null);
  const [convocatoria, setConvocatoria] = useState('');
  const [tipo, setTipo] = useState('');
  const [oferta, setOferta] = useState('');
  const [paginaOfertas, setPaginaOfertas] = useState(1);
  const [cargando, setCargando] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    setCargando(true);
    setError('');
    void consultarReporte({ convocatoria, tipo, oferta })
      .then(setReporte)
      .catch((cause: unknown) =>
        setError(cause instanceof Error ? cause.message : 'No se pudieron cargar los reportes.'),
      )
      .finally(() => setCargando(false));
  }, [convocatoria, tipo, oferta]);

  const opcionesOferta = reporte?.opciones.ofertas ?? [];
  const ofertasDetalle = reporte?.ofertas_detalle ?? [];
  const ofertasPagina = ofertasDetalle.slice((paginaOfertas - 1) * 5, paginaOfertas * 5);
  const metricas = [
    ['Ofertas', reporte?.indicadores.ofertas],
    ['Plazas', reporte?.indicadores.plazas],
    ['Postulantes únicos', reporte?.indicadores.postulantes_unicos],
    ['Postulaciones', reporte?.indicadores.postulaciones],
    ['Habilitados', reporte?.indicadores.habilitados],
    ['Rechazados', reporte?.indicadores.rechazados],
    ['Plazas cubiertas', reporte?.indicadores.plazas_cubiertas],
    ['Plazas vacantes', reporte?.indicadores.plazas_vacantes],
  ] as const;

  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="mb-5">
          <h1 className="page-heading">Reportes y estadísticas</h1>
        </header>
        <div className="content-section grid gap-4 md:grid-cols-3">
          <label className="form-label">
            Convocatoria
            <select
              className="form-input mt-1"
              onChange={(event) => {
                setConvocatoria(event.target.value);
                setOferta('');
                setPaginaOfertas(1);
              }}
              value={convocatoria}
            >
              <option value="">Todas</option>
              {reporte?.opciones.convocatorias.map((item) => (
                <option key={item.id_convocatoria} value={item.id_convocatoria}>
                  {item.numero}/{item.gestion}
                </option>
              ))}
            </select>
          </label>
          <label className="form-label">
            Tipo de auxiliatura
            <select
              className="form-input mt-1"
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
          <label className="form-label">
            Oferta
            <select
              className="form-input mt-1"
              onChange={(event) => setOferta(event.target.value)}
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
        </div>

        {cargando && (
          <p className="mt-5 text-secondary" role="status">
            Cargando reportes…
          </p>
        )}
        {error && (
          <p className="feedback-error mt-5" role="alert">
            {error}
          </p>
        )}
        {!cargando && !error && reporte && (
          <div className="mt-6 space-y-8">
            <section
              aria-label="Indicadores principales"
              className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
            >
              {metricas.map(([label, value]) => (
                <article
                  className="card-surface rounded-2xl border border-line-default p-4"
                  key={label}
                >
                  <p className="text-sm text-secondary">{label}</p>
                  <p className="mt-2 text-2xl font-semibold">{value ?? 0}</p>
                </article>
              ))}
            </section>

            <section>
              <h2 className="section-heading">Postulaciones por estado y tipo</h2>
              <div className="mt-3 grid gap-6 lg:grid-cols-2">
                <Tabla
                  titulo="Por estado"
                  encabezados={['Estado', 'Cantidad']}
                  filas={reporte.postulaciones_por_estado.map((r) => [r.estado, r.cantidad])}
                />
                <Tabla
                  titulo="Por tipo"
                  encabezados={['Tipo', 'Ofertas', 'Plazas', 'Postulaciones']}
                  filas={reporte.por_tipo.map((r) => [
                    r.tipo,
                    r.ofertas,
                    r.plazas,
                    r.postulaciones,
                  ])}
                />
              </div>
            </section>

            <section>
              <h2 className="section-heading">Evaluaciones registradas</h2>
              <p className="mt-2">
                Calificaciones registradas: {reporte.evaluaciones.registradas} · Pendientes:{' '}
                {reporte.evaluaciones.pendientes} · Promedio:{' '}
                {reporte.evaluaciones.promedio_calificaciones_registradas ?? 'Sin calificaciones'} ·
                Rango: {reporte.evaluaciones.minimo ?? '—'}–{reporte.evaluaciones.maximo ?? '—'}
              </p>
            </section>

            <section>
              <h2 className="section-heading">Distribución académica</h2>
              <div className="mt-3 grid gap-6 lg:grid-cols-3">
                <Tabla
                  titulo="Carreras"
                  encabezados={['Carrera', 'Ofertas', 'Postulaciones']}
                  filas={reporte.por_carrera.map((r) => [r.nombre, r.ofertas, r.postulaciones])}
                />
                <Tabla
                  titulo="Materias"
                  encabezados={['Materia', 'Ofertas', 'Postulaciones']}
                  filas={reporte.por_materia.map((r) => [r.nombre, r.ofertas, r.postulaciones])}
                />
                <Tabla
                  titulo="Laboratorios"
                  encabezados={['Laboratorio', 'Ofertas', 'Postulaciones']}
                  filas={reporte.por_laboratorio.map((r) => [r.nombre, r.ofertas, r.postulaciones])}
                />
              </div>
            </section>

            {reporte.por_turno.length > 0 && (
              <section>
                <h2 className="section-heading">Designaciones por turno</h2>
                <Tabla
                  titulo="Turnos"
                  encabezados={['Turno', 'Aula', 'Designaciones']}
                  filas={reporte.por_turno.map((r) => [
                    `${r.hora_inicio ?? ''}–${r.hora_fin ?? ''}`,
                    r.aula ?? '—',
                    r.designaciones,
                  ])}
                />
              </section>
            )}

            <section>
              <h2 className="section-heading">Resultados y ranking por oferta</h2>
              <div className="mt-3 space-y-5">
                {ofertasDetalle.length === 0 && (
                  <p className="text-secondary">No hay datos para los filtros seleccionados.</p>
                )}
                {ofertasPagina.map((item) => (
                  <article
                    className="rounded-2xl border border-line-default p-4"
                    key={item.id_oferta}
                  >
                    <h3 className="font-semibold">
                      {item.tipo} · {item.nombre ?? `Oferta ${item.id_oferta}`} · {item.plazas}{' '}
                      plazas
                    </h3>
                    {!item.ranking_publicado ? (
                      <p className="mt-2 text-secondary">
                        Ranking no visible hasta la publicación de resultados.
                      </p>
                    ) : item.ranking.length > 0 ? (
                      <Tabla
                        titulo="Ranking publicado"
                        encabezados={['Puesto', 'Postulante', 'Puntaje final']}
                        filas={item.ranking.map((r) => [r.puesto, r.postulante, r.puntaje_final])}
                      />
                    ) : (
                      <p className="mt-2 text-secondary">
                        No hay resultados publicados para esta oferta.
                      </p>
                    )}
                    {item.empates.length > 0 && (
                      <p className="mt-2">
                        Empates pendientes de resolución externa:{' '}
                        {item.empates
                          .map(
                            (tie) =>
                              `${tie.puntaje} puntos (${tie.id_postulaciones.length} postulantes)`,
                          )
                          .join('; ')}
                      </p>
                    )}
                    {item.designaciones.length > 0 && (
                      <div className="mt-4">
                        <Tabla
                          titulo="Auxiliares designados"
                          encabezados={['Postulante', 'Turno', 'Aula', 'Inicio', 'Fin']}
                          filas={item.designaciones.map((d) => [
                            d.postulante,
                            d.turno ?? '—',
                            d.aula ?? '—',
                            d.fecha_inicio ?? '—',
                            d.fecha_fin ?? '—',
                          ])}
                        />
                      </div>
                    )}
                  </article>
                ))}
                {ofertasDetalle.length > 5 && (
                  <Pagination
                    pagina={paginaOfertas}
                    ultimaPagina={Math.ceil(ofertasDetalle.length / 5)}
                    onCambiarPagina={setPaginaOfertas}
                  />
                )}
              </div>
            </section>
          </div>
        )}
      </section>
    </main>
  );
};

interface TablaProps {
  titulo: string;
  encabezados: string[];
  filas: Array<Array<string | number>>;
}

const Tabla = ({ titulo, encabezados, filas }: TablaProps) => (
  <div className="overflow-x-auto">
    <h3 className="mb-2 font-semibold">{titulo}</h3>
    <table className="data-table">
      <thead>
        <tr>
          {encabezados.map((heading) => (
            <th key={heading}>{heading}</th>
          ))}
        </tr>
      </thead>
      <tbody>
        {filas.length ? (
          filas.map((row, index) => (
            <tr className="border-t border-line-default" key={`${titulo}-${index}`}>
              {row.map((value, cell) => (
                <td className="p-3" key={`${index}-${cell}`}>
                  {value}
                </td>
              ))}
            </tr>
          ))
        ) : (
          <tr>
            <td className="p-3 text-secondary" colSpan={encabezados.length}>
              Sin datos
            </td>
          </tr>
        )}
      </tbody>
    </table>
  </div>
);

export { ReportesPage };
