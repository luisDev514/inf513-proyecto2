import { useEffect, useState } from 'react';
import { zodResolver } from '@hookform/resolvers/zod';
import { useForm } from 'react-hook-form';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { z } from 'zod';
import { Pagination } from '../../../components/Pagination';
import {
  consultarAvance,
  consultarMerito,
  consultarPermisosEvaluaciones,
  crearAsignacion,
  listarAsignaciones,
  listarDocentesEvaluadores,
  listarEvaluacionesPropias,
  listarMeritos,
  listarOfertasEvaluacion,
  programarEvaluacion,
  registrarCalificacion,
  registrarMeritos,
  urlEvidenciaEvaluacion,
  urlFormularioMeritos,
} from '../services/evaluacionesService';
import type {
  AsignacionEvaluacion,
  DocenteEvaluador,
  EvaluacionPropia,
  MeritoPostulacion,
  OfertaEvaluacion,
} from '../types';

const MeritosPage = () => {
  const [rows, setRows] = useState<MeritoPostulacion[]>([]);
  const [page, setPage] = useState(1);
  const [last, setLast] = useState(1);
  const [error, setError] = useState('');
  const [puedeRegistrar, setPuedeRegistrar] = useState(false);
  useEffect(() => {
    void Promise.all([listarMeritos(page), consultarPermisosEvaluaciones()])
      .then(([r, permisos]) => {
        setRows(r.data);
        setLast(r.meta?.last_page ?? r.last_page ?? 1);
        setPuedeRegistrar(permisos.registrar_meritos);
      })
      .catch((e: unknown) => setError(e instanceof Error ? e.message : 'Error al listar méritos.'));
  }, [page]);
  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex items-center justify-between">
          <div>
            <h1 className="page-heading">Registro de méritos</h1>
            <p className="page-description">
              Puntajes transcritos del formulario oficial (máximo 40).
            </p>
          </div>
        </header>
        {error && <p className="feedback-error">{error}</p>}
        <div className="mt-5 overflow-x-auto">
          <table className="data-table">
            <thead>
              <tr>
                <th>Postulante</th>
                <th>Convocatoria</th>
                <th>Oferta</th>
                <th>Formulario oficial</th>
                <th>Puntaje / 40</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((row) => (
                <tr className="border-t border-line-default" key={row.id_postulacion}>
                  <td className="p-3">{row.postulante}</td>
                  <td className="p-3">{row.convocatoria}</td>
                  <td className="p-3">{row.oferta}</td>
                  <td className="p-3">
                    {row.id_documento_meritos ? (
                      <a
                        className="text-link"
                        download
                        href={urlFormularioMeritos(row.id_postulacion)}
                      >
                        Consultar formulario
                      </a>
                    ) : (
                      'No disponible'
                    )}
                  </td>
                  <td className="p-3">{row.puntaje_meritos ?? 'Pendiente'}</td>
                  <td className="p-3">
                    {puedeRegistrar && (
                      <Link
                        className="text-link"
                        to={`/evaluaciones/meritos/${row.id_postulacion}`}
                      >
                        Registrar / consultar
                      </Link>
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

const esquemaMerito = z.object({ puntaje: z.coerce.number().min(0).max(40) });
const MeritoFormPage = () => {
  const { idPostulacion } = useParams();
  const navigate = useNavigate();
  const [record, setRecord] = useState<MeritoPostulacion | null>(null);
  const [error, setError] = useState('');
  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<z.input<typeof esquemaMerito>, unknown, z.output<typeof esquemaMerito>>({
    resolver: zodResolver(esquemaMerito),
  });
  useEffect(() => {
    if (idPostulacion)
      void consultarMerito(Number(idPostulacion))
        .then(setRecord)
        .catch((e: unknown) =>
          setError(e instanceof Error ? e.message : 'No se cargó el formulario.'),
        );
  }, [idPostulacion]);
  const submit = async (data: { puntaje: number }) => {
    try {
      await registrarMeritos(Number(idPostulacion), data.puntaje);
      navigate('/evaluaciones/meritos');
    } catch (e: unknown) {
      setError(e instanceof Error ? e.message : 'No se guardó el puntaje.');
    }
  };
  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex items-center justify-between">
          <div>
            <h1 className="page-heading">Puntaje de méritos</h1>
            <p className="page-description">
              {record?.postulante} · {record?.convocatoria} · {record?.oferta}
            </p>
          </div>
          <Link className="secondary-button" to="/evaluaciones/meritos">
            Cancelar
          </Link>
        </header>
        {error && <p className="feedback-error mt-4">{error}</p>}
        {record?.resultados_publicados && (
          <p className="feedback-error mt-4">
            Los resultados publicados son definitivos; no se puede cambiar el puntaje.
          </p>
        )}
        {record && (
          <form className="mt-5 max-w-md space-y-4" onSubmit={handleSubmit(submit)}>
            {record.id_documento_meritos && (
              <a className="text-link" download href={urlFormularioMeritos(record.id_postulacion)}>
                Consultar formulario oficial
              </a>
            )}
            <label className="field-label">
              Puntaje transcrito (0–40)
              <input
                className="field-input"
                type="number"
                min="0"
                max="40"
                step="0.01"
                defaultValue={record.puntaje_meritos ?? ''}
                {...register('puntaje')}
              />
            </label>
            {errors.puntaje && <p className="feedback-error">{errors.puntaje.message}</p>}
            <button
              className="primary-button"
              disabled={
                isSubmitting || !record.id_documento_meritos || record.resultados_publicados
              }
              type="submit"
            >
              Guardar puntaje
            </button>
          </form>
        )}
      </section>
    </main>
  );
};

const AsignacionesPage = () => {
  const [rows, setRows] = useState<AsignacionEvaluacion[]>([]);
  const [page, setPage] = useState(1);
  const [last, setLast] = useState(1);
  const [puedeAsignar, setPuedeAsignar] = useState(false);
  const [error, setError] = useState('');
  useEffect(() => {
    void Promise.all([listarAsignaciones(page), consultarPermisosEvaluaciones()])
      .then(([r, permissions]) => {
        setRows(r.data);
        setLast(r.meta?.last_page ?? r.last_page ?? 1);
        setPuedeAsignar(permissions.asignar);
      })
      .catch((e: unknown) =>
        setError(e instanceof Error ? e.message : 'Error al consultar asignaciones.'),
      );
  }, [page]);
  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex items-center justify-between gap-4">
          <h1 className="page-heading">Asignación de evaluadores</h1>
          {puedeAsignar && (
            <Link className="primary-button" to="/evaluaciones/asignaciones/crear">
              Nueva asignación
            </Link>
          )}
        </header>
        {error && <p className="feedback-error">{error}</p>}
        <div className="mt-5 overflow-x-auto">
          <table className="data-table">
            <thead>
              <tr>
                <th>Oferta</th>
                <th>Área</th>
                <th>Titular</th>
                <th>Suplente</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((row) => (
                <tr className="border-t border-line-default" key={row.id_asignacion_evaluador}>
                  <td className="p-3">{row.oferta}</td>
                  <td className="p-3">{row.area ?? 'Oferta completa (Cátedra)'}</td>
                  <td className="p-3">{row.titular}</td>
                  <td className="p-3">{row.suplente ?? '—'}</td>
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

const esquemaAsignacion = z.object({
  oferta: z.string().min(1),
  area: z.string().optional(),
  titular: z.string().min(1),
  suplente: z.string().optional(),
});
const AsignarEvaluadorPage = () => {
  const navigate = useNavigate();
  const [offers, setOffers] = useState<OfertaEvaluacion[]>([]);
  const [teachers, setTeachers] = useState<DocenteEvaluador[]>([]);
  const [error, setError] = useState('');
  const {
    register,
    handleSubmit,
    watch,
    formState: { isSubmitting },
  } = useForm<{ oferta: string; area?: string; titular: string; suplente?: string }>({
    resolver: zodResolver(esquemaAsignacion),
  });
  useEffect(() => {
    void Promise.all([listarOfertasEvaluacion(), listarDocentesEvaluadores()])
      .then(([o, d]) => {
        setOffers(o.data);
        setTeachers(d);
      })
      .catch((e: unknown) =>
        setError(e instanceof Error ? e.message : 'No se pudieron cargar las opciones.'),
      );
  }, []);
  const selected = offers.find((offer) => offer.id_oferta === Number(watch('oferta')));
  const submit = async (data: {
    oferta: string;
    area?: string;
    titular: string;
    suplente?: string;
  }) => {
    try {
      await crearAsignacion({
        id_oferta: Number(data.oferta),
        id_area_oferta: data.area ? Number(data.area) : null,
        id_docente_titular: Number(data.titular),
        id_docente_suplente: data.suplente ? Number(data.suplente) : null,
      });
      navigate('/evaluaciones/asignaciones');
    } catch (e: unknown) {
      setError(e instanceof Error ? e.message : 'No se creó la asignación.');
    }
  };
  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex items-center justify-between">
          <h1 className="page-heading">Nueva asignación</h1>
          <Link className="secondary-button" to="/evaluaciones/asignaciones">
            Cancelar
          </Link>
        </header>
        {error && <p className="feedback-error mt-4">{error}</p>}
        <form className="mt-5 max-w-xl space-y-4" onSubmit={handleSubmit(submit)}>
          <label className="field-label">
            Oferta
            <select className="field-input" {...register('oferta')}>
              <option value="">Seleccione una oferta</option>
              {offers.map((o) => (
                <option key={o.id_oferta} value={o.id_oferta}>
                  {o.tipo} · {o.descripcion} · Conv. {o.convocatoria}
                </option>
              ))}
            </select>
          </label>
          {selected?.tipo === 'Sala de Cómputo' && (
            <label className="field-label">
              Área de evaluación
              <select className="field-input" {...register('area')}>
                <option value="">Seleccione un área</option>
                {selected.areas.map((a) => (
                  <option key={a.id_area_oferta} value={a.id_area_oferta}>
                    {a.area} · {a.ponderacion}%
                  </option>
                ))}
              </select>
            </label>
          )}
          <label className="field-label">
            Docente titular
            <select className="field-input" {...register('titular')}>
              <option value="">Seleccione docente</option>
              {teachers.map((t) => (
                <option key={t.id_docente} value={t.id_docente}>
                  {t.nombre}
                </option>
              ))}
            </select>
          </label>
          <label className="field-label">
            Docente suplente (opcional)
            <select className="field-input" {...register('suplente')}>
              <option value="">Sin suplente</option>
              {teachers
                .filter((t) => String(t.id_docente) !== watch('titular'))
                .map((t) => (
                  <option key={t.id_docente} value={t.id_docente}>
                    {t.nombre}
                  </option>
                ))}
            </select>
          </label>
          <button className="primary-button" disabled={isSubmitting} type="submit">
            Asignar evaluador
          </button>
        </form>
      </section>
    </main>
  );
};

const EvaluacionesMiasPage = () => {
  const [rows, setRows] = useState<EvaluacionPropia[]>([]);
  const [page, setPage] = useState(1);
  const [error, setError] = useState('');
  const [puedeCalificar, setPuedeCalificar] = useState(false);
  const [fechas, setFechas] = useState<Record<string, string>>({});
  const [recarga, setRecarga] = useState(0);
  useEffect(() => {
    void Promise.all([listarEvaluacionesPropias(), consultarPermisosEvaluaciones()])
      .then(([evaluaciones, permisos]) => {
        setRows(evaluaciones);
        setPuedeCalificar(permisos.registrar);
      })
      .catch((e: unknown) =>
        setError(e instanceof Error ? e.message : 'Error al consultar asignaciones.'),
      );
  }, [recarga]);
  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header>
          <h1 className="page-heading">Mis evaluaciones asignadas</h1>
        </header>
        {error && <p className="feedback-error">{error}</p>}
        {rows.slice((page - 1) * 10, page * 10).map((group) => (
          <section className="content-section" key={group.asignacion.id_asignacion_evaluador}>
            <h2 className="section-heading">
              {group.asignacion.convocatoria} · {group.asignacion.oferta} ·{' '}
              {group.asignacion.area ?? 'Cátedra'}
            </h2>
            <p className="text-sm text-secondary">
              {group.asignacion.titular} / {group.asignacion.suplente ?? 'Sin suplente'}
            </p>
            <div className="mt-3 overflow-x-auto">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>Postulante habilitado</th>
                    <th>Programación</th>
                    <th>Calificación</th>
                    <th>Acción</th>
                  </tr>
                </thead>
                <tbody>
                  {group.postulantes.map((p) => (
                    <tr className="border-t border-line-default" key={p.id_postulacion}>
                      <td className="p-3">{p.postulante}</td>
                      <td className="p-3">
                        {p.fecha_programada
                          ? new Date(p.fecha_programada).toLocaleString()
                          : 'Sin programar'}
                      </td>
                      <td className="p-3">
                        {p.calificacion ?? 'Pendiente'}
                        {p.tiene_evidencia && p.id_evaluacion && (
                          <a
                            className="ml-2 text-link"
                            href={urlEvidenciaEvaluacion(p.id_evaluacion)}
                          >
                            Ver evidencia
                          </a>
                        )}
                      </td>
                      <td className="p-3">
                        {p.id_evaluacion ? (
                          p.calificacion !== null ? (
                            'Registrada'
                          ) : puedeCalificar ? (
                            <Link
                              className="text-link"
                              to={`/evaluaciones/calificar/${p.id_postulacion}/${group.asignacion.id_asignacion_evaluador}`}
                            >
                              Registrar calificación
                            </Link>
                          ) : (
                            'Programada'
                          )
                        ) : puedeCalificar && p.fecha_programada ? (
                          <Link
                            className="text-link"
                            to={`/evaluaciones/calificar/${p.id_postulacion}/${group.asignacion.id_asignacion_evaluador}`}
                          >
                            Registrar calificación
                          </Link>
                        ) : (
                          <div className="flex items-center gap-2">
                            <input
                              aria-label="Fecha programada"
                              className="field-input"
                              type="datetime-local"
                              value={
                                fechas[
                                  `${p.id_postulacion}-${group.asignacion.id_asignacion_evaluador}`
                                ] ?? ''
                              }
                              onChange={(event) =>
                                setFechas((current) => ({
                                  ...current,
                                  [`${p.id_postulacion}-${group.asignacion.id_asignacion_evaluador}`]:
                                    event.target.value,
                                }))
                              }
                            />
                            <button
                              className="secondary-button"
                              type="button"
                              onClick={() => {
                                const key = `${p.id_postulacion}-${group.asignacion.id_asignacion_evaluador}`;
                                const fecha = fechas[key];
                                if (!fecha) return;
                                void programarEvaluacion(
                                  p.id_postulacion,
                                  group.asignacion.id_asignacion_evaluador,
                                  fecha,
                                )
                                  .then(() => setRecarga((current) => current + 1))
                                  .catch((e: unknown) =>
                                    setError(
                                      e instanceof Error
                                        ? e.message
                                        : 'No se pudo programar la evaluación.',
                                    ),
                                  );
                              }}
                            >
                              Programar
                            </button>
                          </div>
                        )}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </section>
        ))}
        <Pagination
          pagina={page}
          ultimaPagina={Math.max(1, Math.ceil(rows.length / 10))}
          onCambiarPagina={setPage}
        />
      </section>
    </main>
  );
};

const CalificarPage = () => {
  const { idPostulacion, idAsignacion } = useParams();
  const navigate = useNavigate();
  const [error, setError] = useState('');
  const [evidencia, setEvidencia] = useState<File>();
  const schema = z.object({ calificacion: z.coerce.number().min(0).max(100) });
  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<z.input<typeof schema>, unknown, z.output<typeof schema>>({
    resolver: zodResolver(schema),
  });
  const submit = async (data: { calificacion: number }) => {
    try {
      await registrarCalificacion(
        Number(idPostulacion),
        Number(idAsignacion),
        data.calificacion,
        evidencia,
      );
      navigate('/evaluaciones/mias');
    } catch (e: unknown) {
      setError(e instanceof Error ? e.message : 'No se pudo registrar la calificación.');
    }
  };
  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex items-center justify-between">
          <h1 className="page-heading">Registrar calificación</h1>
          <Link className="secondary-button" to="/evaluaciones/mias">
            Cancelar
          </Link>
        </header>
        {error && <p className="feedback-error mt-4">{error}</p>}
        <form className="mt-5 max-w-md space-y-4" onSubmit={handleSubmit(submit)}>
          <label className="field-label">
            Calificación del examen (0–100)
            <input
              className="field-input"
              type="number"
              step="0.01"
              min="0"
              max="100"
              {...register('calificacion')}
            />
          </label>
          {errors.calificacion && <p className="feedback-error">{errors.calificacion.message}</p>}
          <label className="field-label">
            Evidencia digital del examen (PDF, JPG o PNG; opcional)
            <input
              className="field-input"
              type="file"
              accept=".pdf,.jpg,.jpeg,.png"
              onChange={(event) => setEvidencia(event.target.files?.[0])}
            />
          </label>
          <button className="primary-button" disabled={isSubmitting} type="submit">
            Guardar calificación
          </button>
        </form>
      </section>
    </main>
  );
};

const AvanceEvaluacionesPage = () => {
  const [rows, setRows] = useState<
    Array<{
      id_oferta: number;
      oferta: string | null;
      habilitados: number;
      evaluaciones_completas: number;
      pendientes: number;
    }>
  >([]);
  const [page, setPage] = useState(1);
  const [last, setLast] = useState(1);
  useEffect(() => {
    void consultarAvance(page).then((r) => {
      setRows(r.data);
      setLast(r.meta?.last_page ?? r.last_page ?? 1);
    });
  }, [page]);
  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header>
          <h1 className="page-heading">Avance de evaluaciones por oferta</h1>
        </header>
        <div className="mt-5 overflow-x-auto">
          <table className="data-table">
            <thead>
              <tr>
                <th>Oferta</th>
                <th>Postulantes habilitados</th>
                <th>Evaluaciones completas</th>
                <th>Pendientes</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((r) => (
                <tr className="border-t border-line-default" key={r.id_oferta}>
                  <td className="p-3">{r.oferta}</td>
                  <td className="p-3">{r.habilitados}</td>
                  <td className="p-3">{r.evaluaciones_completas}</td>
                  <td className="p-3">{r.pendientes}</td>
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
  AsignacionesPage,
  AsignarEvaluadorPage,
  AvanceEvaluacionesPage,
  CalificarPage,
  EvaluacionesMiasPage,
  MeritoFormPage,
  MeritosPage,
};
