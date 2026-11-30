import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { ApiError } from '../../../services/api';
import { ConvocatoriaForm } from '../components/ConvocatoriaForm';
import {
  consultarConvocatoria,
  obtenerPermisosConvocatoria,
  publicarConvocatoria,
  editarConvocatoria,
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
  const [publicando, setPublicando] = useState(false);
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
        setConvocatoria(await consultarConvocatoria(identificador));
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
      setMensaje('La convocatoria se actualizó correctamente.');
    } catch (error: unknown) {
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
      setMensaje('La convocatoria se publicó correctamente.');
    } catch (error: unknown) {
      setMensaje(
        error instanceof Error ? error.message : 'No fue posible publicar la convocatoria.',
      );
    } finally {
      setPublicando(false);
    }
  };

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
          <p className="mt-4 text-sm text-rose-700" role="alert">
            {mensaje}
          </p>
        )}
        {cargando ? (
          <p className="mt-6" role="status">
            Cargando convocatoria…
          </p>
        ) : convocatoria && permisos && (modo === 'edit' ? permisos.editar : permisos.consultar) ? (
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
              </div>
            )}
          </>
        ) : null}
      </section>
    </main>
  );
};

export { ConvocatoriaPage };
