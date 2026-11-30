import { useCallback, useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import {
  consultarPostulacionGestion,
  revisarRequisito,
  resolverHabilitacionPostulacion,
  rutaDocumentoAdministrativo,
} from '../services/postulacionesService';
import type { PostulacionGestionDetalle } from '../types';

const RevisionPostulacionPage = () => {
  const { idPostulacion } = useParams();
  const [data, setData] = useState<PostulacionGestionDetalle | null>(null);
  const [error, setError] = useState('');
  const cargar = useCallback(async () => {
    if (idPostulacion) setData(await consultarPostulacionGestion(Number(idPostulacion)));
  }, [idPostulacion]);
  useEffect(() => {
    void cargar().catch((cause: unknown) =>
      setError(cause instanceof Error ? cause.message : 'No fue posible cargar el expediente.'),
    );
  }, [cargar]);
  const revisar = async (verification: number, state: 'Observado' | 'Cumplido') => {
    const observations =
      state === 'Observado' ? window.prompt('Observaciones para el postulante:') : '';
    if (state === 'Observado' && observations === null) return;
    try {
      await revisarRequisito(Number(idPostulacion), verification, state, observations ?? '');
      await cargar();
    } catch (cause: unknown) {
      setError(cause instanceof Error ? cause.message : 'No se pudo registrar la revisión.');
    }
  };
  const resolver = async () => {
    try {
      await resolverHabilitacionPostulacion(Number(idPostulacion));
      await cargar();
    } catch (cause: unknown) {
      setError(cause instanceof Error ? cause.message : 'No se pudo resolver la habilitación.');
    }
  };
  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex items-center justify-between gap-4">
          <div>
            <h1 className="page-heading">Revisión de expediente</h1>
            <p className="page-description">
              {data?.postulante} · Convocatoria {data?.convocatoria.numero}/
              {data?.convocatoria.gestion}
            </p>
          </div>
          <Link className="secondary-button" to="/postulaciones/gestion">
            Volver al listado
          </Link>
        </header>
        {error && (
          <p className="feedback-error mt-4" role="alert">
            {error}
          </p>
        )}
        <p className="mt-4">
          Resultado: <strong>{data?.estado_habilitacion ?? 'Pendiente de revisión'}</strong>
        </p>
        <button
          className="primary-button mt-3"
          disabled={data?.estado_habilitacion !== null}
          onClick={() => void resolver()}
          type="button"
        >
          Resolver habilitación o rechazo
        </button>
        <div className="mt-5 overflow-x-auto">
          <table className="data-table">
            <thead>
              <tr>
                <th>Requisito</th>
                <th>Estado</th>
                <th>Observaciones</th>
                <th>Documentos</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody>
              {data?.requisitos.map((r) => (
                <tr className="border-t border-line-default" key={r.id_verificacion}>
                  <td className="p-3">{r.nombre}</td>
                  <td className="p-3">{r.estado ?? 'Pendiente'}</td>
                  <td className="p-3">
                    {r.observaciones ?? '—'}
                    {r.fecha_limite_subsanacion && (
                      <p className="text-sm">
                        Subsanar hasta {new Date(r.fecha_limite_subsanacion).toLocaleString()}
                      </p>
                    )}
                  </td>
                  <td className="p-3">
                    {r.documentos.map((d) => (
                      <a
                        className="text-link mr-3"
                        download
                        href={rutaDocumentoAdministrativo(d.id_documento)}
                        key={d.id_documento}
                      >
                        {d.tipo ?? 'Descargar'}
                      </a>
                    ))}
                  </td>
                  <td className="p-3">
                    <div className="flex gap-2">
                      <button
                        className="secondary-button"
                        disabled={r.estado === 'Cumplido'}
                        onClick={() => void revisar(r.id_verificacion, 'Observado')}
                        type="button"
                      >
                        Observar
                      </button>
                      <button
                        className="primary-button"
                        disabled={r.estado === 'Cumplido'}
                        onClick={() => void revisar(r.id_verificacion, 'Cumplido')}
                        type="button"
                      >
                        Cumplido
                      </button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </section>
    </main>
  );
};
export { RevisionPostulacionPage };
