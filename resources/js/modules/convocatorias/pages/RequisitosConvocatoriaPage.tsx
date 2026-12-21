import { useCallback, useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { ApiError } from '../../../services/api';
import { RequisitosConvocatoriaTable } from '../components/RequisitosConvocatoriaTable';
import { listarRequisitos, obtenerPermisosRequisitos } from '../services/requisitosService';
import type { PermisosRequisitosConvocatoria, RequisitoConvocatoria } from '../types';

const RequisitosConvocatoriaPage = () => {
  const { id } = useParams<{ id: string }>();
  const idConvocatoria = Number(id);
  const [requisitos, setRequisitos] = useState<RequisitoConvocatoria[]>([]);
  const [permisos, setPermisos] = useState<PermisosRequisitosConvocatoria | null>(null);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [cargando, setCargando] = useState(true);

  const cargar = useCallback(async (): Promise<void> => {
    if (!Number.isInteger(idConvocatoria) || idConvocatoria < 1) {
      setMensaje('El identificador de convocatoria no es válido.');
      setCargando(false);
      return;
    }

    setCargando(true);
    setMensaje(null);
    try {
      const nuevosPermisos = await obtenerPermisosRequisitos(idConvocatoria);
      setPermisos(nuevosPermisos);
      if (!nuevosPermisos.listar) {
        setRequisitos([]);
        return;
      }
      setRequisitos(await listarRequisitos(idConvocatoria));
    } catch (error: unknown) {
      setMensaje(
        error instanceof ApiError && error.status === 404
          ? 'La convocatoria solicitada no existe.'
          : error instanceof Error
            ? error.message
            : 'No fue posible cargar los requisitos.',
      );
    } finally {
      setCargando(false);
    }
  }, [idConvocatoria]);

  useEffect(() => {
    void cargar();
  }, [cargar]);

  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <Link className="text-sm text-blue-700 underline" to="/convocatorias">
          Volver a convocatorias
        </Link>
        <div className="mt-4 flex flex-wrap items-start justify-between gap-4">
          <div>
            <h1 className="text-2xl font-semibold">
              Requisitos de la convocatoria {permisos?.numero_convocatoria ?? '—'}/
              {permisos?.gestion_convocatoria ?? '—'}
            </h1>
            <p className="mt-2 text-sm text-slate-600 dark:text-slate-300">
              Define requisitos generales o aplicables a una modalidad de oferta.
            </p>
          </div>
          {permisos?.registrar && (
            <Link
              className="primary-button"
              to={`/convocatorias/${idConvocatoria}/requisitos/crear`}
            >
              Nuevo requisito
            </Link>
          )}
        </div>

        {mensaje && (
          <p className="mt-4 text-sm text-rose-700" role="alert">
            {mensaje}
          </p>
        )}
        {permisos?.configurable === false && (
          <p className="mt-4 rounded-lg bg-amber-100 p-3 text-sm text-amber-900" role="status">
            La convocatoria publicada no permite modificar los requisitos.
          </p>
        )}
        {cargando ? (
          <p className="mt-6" role="status">
            Cargando requisitos…
          </p>
        ) : permisos?.listar ? (
          <RequisitosConvocatoriaTable
            requisitos={requisitos}
            idConvocatoria={idConvocatoria}
            puedeConsultar={permisos.consultar}
            puedeEditar={permisos.editar}
          />
        ) : permisos ? (
          <p className="mt-6">No tiene privilegio para listar los requisitos.</p>
        ) : null}
      </section>
    </main>
  );
};

export { RequisitosConvocatoriaPage };
