import { useCallback, useEffect, useState } from 'react';
import { zodResolver } from '@hookform/resolvers/zod';
import { useForm } from 'react-hook-form';
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom';
import { z } from 'zod';
import { Pagination } from '../../../components/Pagination';
import {
  calcularResultadosOferta,
  consultarDetalleResultado,
  consultarPermisosResultados,
  consultarResultadosPropios,
  finalizarProceso,
  listarDesignaciones,
  listarOfertasResultado,
  publicarResultados,
  registrarDesignacion,
  darDeBajaDesignacion,
} from '../services/resultadosService';
import type {
  DetalleOfertaResultado,
  FilaResultado,
  OfertaResultado,
  PermisosResultados,
} from '../types';

const ResultadosOfertasPage = () => {
  const [rows, setRows] = useState<OfertaResultado[]>([]);
  const [page, setPage] = useState(1);
  const [last, setLast] = useState(1);
  const [error, setError] = useState('');
  useEffect(() => {
    void listarOfertasResultado(page)
      .then((result) => {
        setRows(result.data);
        setLast(result.meta?.last_page ?? result.last_page ?? 1);
      })
      .catch((cause: unknown) =>
        setError(cause instanceof Error ? cause.message : 'No se consultaron las ofertas.'),
      );
  }, [page]);
  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header>
          <h1 className="page-heading">Resultados finales y ranking</h1>
        </header>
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
                <th>Oferta</th>
                <th>Plazas</th>
                <th>Designadas</th>
                <th>Pendientes</th>
                <th>Resultados</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((row) => (
                <tr className="border-t border-line-default" key={row.id_oferta}>
                  <td className="p-3">{row.convocatoria}</td>
                  <td className="p-3">
                    {row.tipo} · {row.oferta}
                  </td>
                  <td className="p-3">{row.plazas}</td>
                  <td className="p-3">{row.designadas}</td>
                  <td className="p-3">{row.pendientes}</td>
                  <td className="p-3">
                    {row.publicada ? 'Publicados' : row.completo ? 'Calculados' : 'Incompletos'}
                  </td>
                  <td className="p-3">
                    <Link className="text-link" to={`/resultados/ofertas/${row.id_oferta}`}>
                      Consultar detalle
                    </Link>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <Pagination pagina={page} ultimaPagina={last} onCambiarPagina={setPage} />
      </section>
    </main>
  );
};

const DetalleResultadosPage = () => {
  const { idOferta } = useParams();
  const [detail, setDetail] = useState<DetalleOfertaResultado | null>(null);
  const [permissions, setPermissions] = useState<PermisosResultados | null>(null);
  const [error, setError] = useState('');
  const load = useCallback(async () => {
    const [result, access] = await Promise.all([
      consultarDetalleResultado(Number(idOferta)),
      consultarPermisosResultados(),
    ]);
    setDetail(result);
    setPermissions(access);
    setError('');
  }, [idOferta]);
  useEffect(() => {
    void load().catch((e: unknown) =>
      setError(e instanceof Error ? e.message : 'No se cargaron los resultados.'),
    );
  }, [load]);
  const run = async (operation: () => Promise<unknown>) => {
    try {
      await operation();
      await load();
    } catch (e: unknown) {
      setError(e instanceof Error ? e.message : 'La operación no se completó.');
    }
  };
  const rows: FilaResultado[] = detail?.completo ? detail.ranking : (detail?.postulaciones ?? []);
  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex flex-wrap items-center justify-between gap-4">
          <div>
            <h1 className="page-heading">Resultado de la oferta</h1>
            <p className="page-description">
              {detail?.tipo} · {detail?.oferta} · Convocatoria {detail?.convocatoria.numero}/
              {detail?.convocatoria.gestion}
            </p>
          </div>
          <Link className="secondary-button" to="/resultados">
            Volver
          </Link>
        </header>
        {error && (
          <p className="feedback-error mt-4" role="alert">
            {error}
          </p>
        )}
        <p className="mt-4">
          Plazas: {detail?.plazas} · Designadas: {detail?.designaciones.length} · Disponibles:{' '}
          {Math.max(0, (detail?.plazas ?? 0) - (detail?.designaciones.length ?? 0))}
        </p>
        {detail?.pendientes.length ? (
          <section className="content-section">
            <h2 className="section-heading">Postulaciones con resultados pendientes</h2>
            <ul className="mt-2 list-disc pl-6">
              {detail.pendientes.map((p) => (
                <li key={p.id_postulacion}>
                  Postulación #{p.id_postulacion}:{' '}
                  {p.puntaje_meritos === null ? 'méritos pendientes' : 'resultado final pendiente'}
                </li>
              ))}
            </ul>
          </section>
        ) : null}
        <div className="my-4 flex flex-wrap gap-3">
          {permissions?.calcular && (
            <button
              className="primary-button"
              onClick={() => void run(() => calcularResultadosOferta(Number(idOferta)))}
              type="button"
            >
              Calcular resultados finales
            </button>
          )}
          {permissions?.publicar &&
            detail?.convocatoria.fecha_publicacion_resultados !== null &&
            Date.parse(detail?.convocatoria.fecha_publicacion_resultados ?? '') <= Date.now() &&
            detail?.completo && (
              <button
                className="primary-button"
                onClick={() => void run(() => publicarResultados(detail.id_convocatoria))}
                type="button"
              >
                Publicar resultados
              </button>
            )}
          {permissions?.designar &&
            detail?.convocatoria.fecha_publicacion_resultados &&
            (!detail.convocatoria.fecha_finalizacion ||
              Date.parse(detail.convocatoria.fecha_finalizacion) > Date.now()) && (
              <button
                className="secondary-button"
                onClick={() => void run(() => finalizarProceso(detail.id_convocatoria))}
                type="button"
              >
                Finalizar proceso
              </button>
            )}
        </div>
        {!!detail?.empates.length && (
          <div className="feedback-warning mt-3">
            <strong>Empates pendientes de resolución externa:</strong>
            {detail.empates.map((tie) => (
              <p key={tie.puntaje}>
                Puntaje {tie.puntaje}: postulaciones {tie.id_postulaciones.join(', ')}
              </p>
            ))}
          </div>
        )}
        <div className="mt-5 overflow-x-auto">
          <table className="data-table">
            <thead>
              <tr>
                <th>Puesto</th>
                <th>Postulante</th>
                <th>Méritos / 40</th>
                <th>Evaluaciones registradas</th>
                <th>Resultado / 100</th>
                <th>Designación</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((row) => (
                <tr className="border-t border-line-default" key={row.id_postulacion}>
                  <td className="p-3">{row.puesto ?? '—'}</td>
                  <td className="p-3">{row.postulante}</td>
                  <td className="p-3">{row.puntaje_meritos ?? 'Pendiente'}</td>
                  <td className="p-3">
                    {row.evaluaciones.length === 0
                      ? 'Sin evaluaciones'
                      : row.evaluaciones.map((evaluacion, index) => (
                          <div key={`${row.id_postulacion}-${index}`}>
                            {evaluacion.area ?? 'Cátedra'}: {evaluacion.calificacion ?? 'Pendiente'} / 100
                          </div>
                        ))}
                  </td>
                  <td className="p-3">{row.puntaje_examen ?? 'Pendiente'}</td>
                  <td className="p-3">{row.puntaje_final ?? 'Pendiente'}</td>
                  <td className="p-3">
                    {row.designada ? (
                      'Designada'
                    ) : permissions?.designar &&
                      detail?.convocatoria.fecha_publicacion_resultados &&
                      (!detail.convocatoria.fecha_finalizacion ||
                        Date.parse(detail.convocatoria.fecha_finalizacion) > Date.now()) ? (
                      <Link
                        className="text-link"
                        to={`/resultados/designar?idPostulacion=${row.id_postulacion}&idOferta=${detail.id_oferta}`}
                      >
                        Asignar plaza
                      </Link>
                    ) : (
                      '—'
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <section className="content-section">
          <h2 className="section-heading">Designaciones realizadas</h2>
          <div className="mt-3 overflow-x-auto">
            <table className="data-table">
              <thead>
                <tr>
                  <th>Postulante</th>
                  <th>Puntaje final</th>
                  <th>Turno</th>
                </tr>
              </thead>
              <tbody>
                {detail?.designaciones.map((d) => (
                  <tr className="border-t border-line-default" key={d.id_designacion}>
                    <td className="p-3">{d.postulante}</td>
                    <td className="p-3">{d.puntaje_final ?? '—'}</td>
                    <td className="p-3">{d.turno ?? 'No aplica'}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>
      </section>
    </main>
  );
};

const esquemaDesignacion = z
  .object({ fecha_inicio: z.string().optional(), fecha_fin: z.string().optional() })
  .refine((v) => !v.fecha_inicio || !v.fecha_fin || v.fecha_fin >= v.fecha_inicio, {
    message: 'La fecha fin debe ser igual o posterior a la fecha de inicio.',
    path: ['fecha_fin'],
  });
const DesignarPage = () => {
  const [search] = useSearchParams();
  const navigate = useNavigate();
  const idPostulacion = Number(search.get('idPostulacion'));
  const idOferta = Number(search.get('idOferta'));
  const [detail, setDetail] = useState<DetalleOfertaResultado | null>(null);
  const [error, setError] = useState('');
  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<z.infer<typeof esquemaDesignacion>>({ resolver: zodResolver(esquemaDesignacion) });
  const [turno, setTurno] = useState('');
  useEffect(() => {
    void consultarDetalleResultado(idOferta)
      .then((data) => setDetail(data))
      .catch((e: unknown) => setError(e instanceof Error ? e.message : 'No se cargó la oferta.'));
  }, [idOferta]);
  const submit = async (values: z.infer<typeof esquemaDesignacion>) => {
    try {
      await registrarDesignacion({
        id_postulacion: idPostulacion,
        id_turno: turno ? Number(turno) : null,
        ...values,
      });
      navigate(`/resultados/ofertas/${idOferta}`);
    } catch (e: unknown) {
      setError(e instanceof Error ? e.message : 'No se registró la designación.');
    }
  };
  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex items-center justify-between">
          <div>
            <h1 className="page-heading">Asignar plaza</h1>
            <p className="page-description">
              {detail?.tipo} · {detail?.oferta} · Postulación #{idPostulacion}
            </p>
          </div>
          <Link className="secondary-button" to={`/resultados/ofertas/${idOferta}`}>
            Cancelar
          </Link>
        </header>
        {error && (
          <p className="feedback-error mt-4" role="alert">
            {error}
          </p>
        )}
        <form className="mt-5 max-w-xl space-y-4" onSubmit={handleSubmit(submit)}>
          {detail?.tipo === 'Sala de Cómputo' && (
            <label className="field-label">
              Turno de la oferta
              <select
                className="field-input"
                value={turno}
                onChange={(event) => setTurno(event.target.value)}
                required
              >
                <option value="">Seleccione un turno</option>
                {detail.turnos.map((t) => (
                  <option key={t.id_turno} value={t.id_turno}>
                    {t.etiqueta}
                  </option>
                ))}
              </select>
            </label>
          )}
          <label className="field-label">
            Fecha de inicio (opcional)
            <input className="field-input" type="date" {...register('fecha_inicio')} />
          </label>
          <label className="field-label">
            Fecha de fin (opcional)
            <input className="field-input" type="date" {...register('fecha_fin')} />
          </label>
          {errors.fecha_fin && <p className="feedback-error">{errors.fecha_fin.message}</p>}
          <button className="primary-button" disabled={isSubmitting || !detail} type="submit">
            Confirmar designación
          </button>
        </form>
      </section>
    </main>
  );
};

const DesignacionesPage = () => {
  const [rows, setRows] = useState<
    Array<{
      id_designacion: number;
      postulante: string;
      oferta: string | null;
      turno: string | null;
      puntaje_final: number | null;
    }>
  >([]);
  const [page, setPage] = useState(1);
  const [last, setLast] = useState(1);
  const [error, setError] = useState('');
  const [refresh, setRefresh] = useState(0);
  const [justificaciones, setJustificaciones] = useState<Record<number, string>>({});
  const [puedeRegistrar, setPuedeRegistrar] = useState(false);
  useEffect(() => {
    void Promise.all([listarDesignaciones(page), consultarPermisosResultados()])
      .then(([result, permisos]) => {
        setRows(result.data);
        setLast(result.meta?.last_page ?? result.last_page ?? 1);
        setPuedeRegistrar(permisos.designar);
      })
      .catch((e: unknown) =>
        setError(e instanceof Error ? e.message : 'Error al consultar designaciones.'),
      );
  }, [page, refresh]);
  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header>
          <h1 className="page-heading">Designaciones realizadas</h1>
        </header>
        {error && <p className="feedback-error">{error}</p>}
        <div className="mt-5 overflow-x-auto">
          <table className="data-table">
            <thead>
              <tr>
                <th>Postulante</th>
                <th>Oferta</th>
                <th>Resultado</th>
                <th>Turno</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((d) => (
                <tr className="border-t border-line-default" key={d.id_designacion}>
                  <td className="p-3">{d.postulante}</td>
                  <td className="p-3">{d.oferta}</td>
                  <td className="p-3">{d.puntaje_final ?? '—'}</td>
                  <td className="p-3">{d.turno ?? 'No aplica'}</td>
                  <td className="p-3">
                    {puedeRegistrar && (
                      <div className="flex items-center gap-2">
                        <input
                          className="field-input"
                          aria-label={`Justificación para ${d.postulante}`}
                          maxLength={2000}
                          value={justificaciones[d.id_designacion] ?? ''}
                          onChange={(event) =>
                            setJustificaciones((current) => ({
                              ...current,
                              [d.id_designacion]: event.target.value,
                            }))
                          }
                        />
                        <button
                          className="secondary-button"
                          type="button"
                          disabled={(justificaciones[d.id_designacion] ?? '').trim().length < 10}
                          onClick={() => {
                            if (
                              !window.confirm(
                                '¿Dar de baja esta designación? La operación queda registrada.',
                              )
                            ) {
                              return;
                            }
                            void darDeBajaDesignacion(
                              d.id_designacion,
                              justificaciones[d.id_designacion],
                            )
                              .then(() => setRefresh((current) => current + 1))
                              .catch((e: unknown) =>
                                setError(
                                  e instanceof Error
                                    ? e.message
                                    : 'No se pudo dar de baja la designación.',
                                ),
                              );
                          }}
                        >
                          Dar de baja
                        </button>
                      </div>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <Pagination pagina={page} ultimaPagina={last} onCambiarPagina={setPage} />
      </section>
    </main>
  );
};

const ResultadosPropiosPage = () => {
  const [rows, setRows] = useState<
    Array<{
      id_postulacion: number;
      convocatoria: string;
      oferta: string | null;
      puntaje_meritos: number;
      puntaje_examen: number;
      puntaje_final: number;
      designacion: unknown;
    }>
  >([]);
  const [page, setPage] = useState(1);
  const [last, setLast] = useState(1);
  const [error, setError] = useState('');
  useEffect(() => {
    void consultarResultadosPropios(page)
      .then((result) => {
        setRows(result.data as typeof rows);
        setLast(result.meta?.last_page ?? result.last_page ?? 1);
      })
      .catch((e: unknown) =>
        setError(e instanceof Error ? e.message : 'Los resultados aún no están disponibles.'),
      );
  }, [page]);
  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header>
          <h1 className="page-heading">Mis resultados</h1>
          <p className="page-description">Solo se muestran resultados publicados.</p>
        </header>
        {error && <p className="feedback-error">{error}</p>}
        <div className="mt-5 overflow-x-auto">
          <table className="data-table">
            <thead>
              <tr>
                <th>Convocatoria</th>
                <th>Oferta</th>
                <th>Méritos / 40</th>
                <th>Examen / 60</th>
                <th>Total / 100</th>
                <th>Designación</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((r) => (
                <tr className="border-t border-line-default" key={r.id_postulacion}>
                  <td className="p-3">{r.convocatoria}</td>
                  <td className="p-3">{r.oferta}</td>
                  <td className="p-3">{r.puntaje_meritos}</td>
                  <td className="p-3">{r.puntaje_examen}</td>
                  <td className="p-3">{r.puntaje_final}</td>
                  <td className="p-3">{r.designacion ? 'Designada' : 'Sin designación'}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <Pagination pagina={page} ultimaPagina={last} onCambiarPagina={setPage} />
      </section>
    </main>
  );
};

export {
  DesignacionesPage,
  DesignarPage,
  DetalleResultadosPage,
  ResultadosOfertasPage,
  ResultadosPropiosPage,
};
