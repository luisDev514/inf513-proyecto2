import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { ApiError } from '../../../services/api';
import { ConvocatoriaForm } from '../components/ConvocatoriaForm';
import {
  consultarConvocatoria,
  obtenerPermisosConvocatoria,
  publicarConvocatoria,
  editarConvocatoria,
  iniciarEvaluacionConvocatoria,
  cancelarConvocatoria,
} from '../services/convocatoriasService';
import type { Convocatoria, PermisosConvocatoria } from '../types';

interface ConvocatoriaPageProps {
  modo: 'view' | 'edit';
}

const ConvocatoriaPage = ({ modo }: ConvocatoriaPageProps) => {
  const { id } = useParams<{ id: string }>();
  const identificador = Number(id);
  const [convocatoria, setConvocatoria] = useState<Convocatoria | null>(null);
  const [permisos, setPermisos] = useState<PermisosConvocatoria | null>(null);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [tipoMensaje, setTipoMensaje] = useState<'success' | 'error'>('error');
  const [publicando, setPublicando] = useState(false);
  const [iniciandoEvaluacion, setIniciandoEvaluacion] = useState(false);
  const [cancelando, setCancelando] = useState(false);
  const [guardando, setGuardando] = useState(false);
  const [cargando, setCargando] = useState(true);

  useEffect(() => {
    if (!Number.isInteger(identificador) || identificador < 1) {
      setMensaje('El identificador de convocatoria no es válido.');
      setCargando(false);
      return;
    }

    const cargar = async (): Promise<void> => {
      try {
        const nuevosPermisos = await obtenerPermisosConvocatoria();
        setPermisos(nuevosPermisos);
        if (modo === 'edit' ? !nuevosPermisos.editar : !nuevosPermisos.consultar) {
          setMensaje(
            modo === 'edit'
              ? 'No tiene privilegio para editar convocatorias.'
              : 'No tiene privilegio para consultar convocatorias.',
          );
          return;
        }
        const registro = await consultarConvocatoria(identificador);
        setConvocatoria(registro);
        const estado = (registro.estado ?? '').trim().toLocaleLowerCase();
        if (
          modo === 'edit' &&
          ['publicada', 'en evaluación', 'finalizada', 'cancelada'].includes(estado)
        ) {
          setMensaje('Esta convocatoria ya no permite editarse por su estado actual.');
        }
      } catch (error: unknown) {
        setMensaje(
          error instanceof ApiError && error.status === 404
            ? 'La convocatoria solicitada no existe.'
            : error instanceof Error
              ? error.message
              : 'No fue posible consultar la convocatoria.',
        );
      } finally {
        setCargando(false);
      }
    };

    void cargar();
  }, [identificador, modo]);

  const guardar = async (valores: import('../esquemas').ValoresConvocatoria): Promise<void> => {
    setGuardando(true);
    try {
      setConvocatoria(await editarConvocatoria(identificador, valores));
      setTipoMensaje('success');
      setMensaje('La convocatoria se actualizó correctamente.');
    } catch (error: unknown) {
      setTipoMensaje('error');
      setMensaje(
        error instanceof Error ? error.message : 'No fue posible actualizar la convocatoria.',
      );
      throw error;
    } finally {
      setGuardando(false);
    }
  };

  const publicar = async (): Promise<void> => {
    if (!window.confirm('¿Confirma que desea publicar esta convocatoria?')) {
      return;
    }

    setPublicando(true);
    setMensaje(null);
    try {
      const actualizada = await publicarConvocatoria(identificador);
      setConvocatoria(actualizada);
      setTipoMensaje('success');
      setMensaje('La convocatoria se publicó correctamente.');
    } catch (error: unknown) {
      setTipoMensaje('error');
      setMensaje(
        error instanceof Error ? error.message : 'No fue posible publicar la convocatoria.',
      );
    } finally {
      setPublicando(false);
    }
  };

  const iniciarEvaluacion = async (): Promise<void> => {
    if (!window.confirm('¿Confirma el inicio de la etapa de evaluación?')) return;
    setIniciandoEvaluacion(true);
    setMensaje(null);
    try {
      setConvocatoria(await iniciarEvaluacionConvocatoria(identificador));
      setTipoMensaje('success');
      setMensaje('La convocatoria pasó al estado En evaluación.');
    } catch (error: unknown) {
      setTipoMensaje('error');
      setMensaje(error instanceof Error ? error.message : 'No fue posible iniciar la evaluación.');
    } finally {
      setIniciandoEvaluacion(false);
    }
  };

  const cancelar = async (): Promise<void> => {
    if (!window.confirm('La cancelación es irreversible. ¿Confirma cancelar esta convocatoria?')) {
      return;
    }
    setCancelando(true);
    setMensaje(null);
    try {
      setConvocatoria(await cancelarConvocatoria(identificador));
      setTipoMensaje('success');
      setMensaje('La convocatoria se canceló correctamente.');
    } catch (error: unknown) {
      setTipoMensaje('error');
      setMensaje(
        error instanceof Error ? error.message : 'No fue posible cancelar la convocatoria.',
      );
    } finally {
      setCancelando(false);
    }
  };

  const fechaCierreVencida = Boolean(
    convocatoria?.fecha_cierre && Date.parse(convocatoria.fecha_cierre) <= Date.now(),
  );
  const fechaEvaluacionLlegada = Boolean(
    convocatoria?.fecha_inicio_evaluacion &&
    Date.parse(convocatoria.fecha_inicio_evaluacion) <= Date.now(),
  );
  const estadoBloqueado = ['publicada', 'en evaluación', 'finalizada', 'cancelada'].includes(
    (convocatoria?.estado ?? '').trim().toLocaleLowerCase(),
  );

  return (
    <main className="min-h-screen bg-slate-100 px-4 py-10 dark:bg-slate-950">
      <section className="mx-auto max-w-5xl rounded-3xl bg-white p-7 dark:bg-slate-900">
        <Link className="text-sm text-blue-700 underline" to="/convocatorias">
          Volver a convocatorias
        </Link>
        <h1 className="mt-4 text-2xl font-semibold">
          {modo === 'view' ? 'Detalle de convocatoria' : 'Editar convocatoria'}
        </h1>
        {mensaje && (
          <p
            className={`mt-4 text-sm ${tipoMensaje === 'success' ? 'feedback-success' : 'feedback-error'}`}
            role={tipoMensaje === 'success' ? 'status' : 'alert'}
          >
            {mensaje}
          </p>
        )}
        {cargando ? (
          <p className="mt-6" role="status">
            Cargando convocatoria…
          </p>
        ) : convocatoria &&
          permisos &&
          (modo === 'edit' ? permisos.editar && !estadoBloqueado : permisos.consultar) ? (
          <>
            <ConvocatoriaForm
              modo={modo}
              convocatoria={convocatoria}
              puedeEditar={permisos.editar}
              onSubmit={guardar}
              enviando={guardando}
            />
            {modo === 'view' && (
              <div className="mt-5 flex flex-wrap gap-x-5 gap-y-2">
                <p className="text-sm text-slate-700 dark:text-slate-200">
                  Estado: {convocatoria.estado ?? 'sin definir'}
                </p>
                <Link
                  className="mt-3 inline-block text-blue-700 underline"
                  to={`/convocatorias/${convocatoria.id_convocatoria}/ofertas`}
                >
                  Gestionar ofertas
                </Link>
                <Link
                  className="mt-3 inline-block text-blue-700 underline"
                  to={`/convocatorias/${convocatoria.id_convocatoria}/requisitos`}
                >
                  Gestionar requisitos
                </Link>
                {permisos.publicar && !convocatoria.estado && (
                  <button
                    className="primary-button"
                    disabled={publicando}
                    onClick={() => void publicar()}
                    type="button"
                  >
                    {publicando ? 'Publicando…' : 'Publicar convocatoria'}
                  </button>
                )}
                {permisos.publicar &&
                  convocatoria.estado?.trim().toLocaleLowerCase() === 'publicada' && (
                    <div className="flex flex-wrap items-center gap-3">
                      <button
                        className="primary-button"
                        disabled={
                          iniciandoEvaluacion || !fechaCierreVencida || !fechaEvaluacionLlegada
                        }
                        onClick={() => void iniciarEvaluacion()}
                        type="button"
                      >
                        {iniciandoEvaluacion ? 'Iniciando evaluación…' : 'Iniciar evaluación'}
                      </button>
                      {!fechaEvaluacionLlegada && (
                        <button
                          className="secondary-button"
                          disabled={cancelando}
                          onClick={() => void cancelar()}
                          type="button"
                        >
                          {cancelando ? 'Cancelando…' : 'Cancelar convocatoria'}
                        </button>
                      )}
                      {(!fechaCierreVencida || !fechaEvaluacionLlegada) && (
                        <p className="text-sm text-content-secondary">
                          Se habilitará cuando cierre el periodo y llegue la fecha de inicio
                          configurada.
                        </p>
                      )}
                    </div>
                  )}
              </div>
            )}
          </>
        ) : null}
      </section>
    </main>
  );
};

export { ConvocatoriaPage };
