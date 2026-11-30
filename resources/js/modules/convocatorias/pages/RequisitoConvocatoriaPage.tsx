import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ApiError } from '../../../services/api';
import { RequisitoForm } from '../components/RequisitoForm';
import {
  consultarRequisito,
  editarRequisito,
  obtenerPermisosRequisitos,
} from '../services/requisitosService';
import type { ValoresRequisitoConvocatoria } from '../esquemasRequisitos';
import type { PermisosRequisitosConvocatoria, RequisitoConvocatoria } from '../types';

interface RequisitoConvocatoriaPageProps {
  modo: 'view' | 'edit';
}

const RequisitoConvocatoriaPage = ({ modo }: RequisitoConvocatoriaPageProps) => {
  const navigate = useNavigate();
  const { id, idRequisito } = useParams<{ id: string; idRequisito: string }>();
  const idConvocatoria = Number(id);
  const identificadorRequisito = Number(idRequisito);
  const [requisito, setRequisito] = useState<RequisitoConvocatoria | null>(null);
  const [permisos, setPermisos] = useState<PermisosRequisitosConvocatoria | null>(null);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [cargando, setCargando] = useState(true);

  useEffect(() => {
    if (
      !Number.isInteger(idConvocatoria) ||
      idConvocatoria < 1 ||
      !Number.isInteger(identificadorRequisito) ||
      identificadorRequisito < 1
    ) {
      setMensaje('Los identificadores de convocatoria o requisito no son válidos.');
      setCargando(false);
      return;
    }

    const cargar = async (): Promise<void> => {
      setCargando(true);
      setRequisito(null);
      try {
        const nuevosPermisos = await obtenerPermisosRequisitos(idConvocatoria);
        setPermisos(nuevosPermisos);
        if (!nuevosPermisos.consultar) {
          setMensaje('No tiene privilegio para consultar requisitos.');
          return;
        }
        setRequisito(await consultarRequisito(idConvocatoria, identificadorRequisito));
        setMensaje(null);
      } catch (error: unknown) {
        setMensaje(
          error instanceof ApiError && error.status === 404
            ? 'El requisito solicitado no existe en esta convocatoria.'
            : error instanceof Error
              ? error.message
              : 'No fue posible consultar el requisito.',
        );
      } finally {
        setCargando(false);
      }
    };

    void cargar();
  }, [idConvocatoria, identificadorRequisito]);

  const guardar = async (valores: ValoresRequisitoConvocatoria): Promise<void> => {
    setMensaje(null);
    try {
      await editarRequisito(idConvocatoria, identificadorRequisito, valores);
      navigate(`/convocatorias/${idConvocatoria}/requisitos/${identificadorRequisito}`, {
        replace: true,
      });
    } catch (error: unknown) {
      if (error instanceof ApiError && error.validationErrors) {
        throw error;
      }
      setMensaje(
        error instanceof Error ? error.message : 'No fue posible actualizar el requisito.',
      );
    }
  };

  return (
    <main className="min-h-screen bg-slate-100 px-4 py-10 dark:bg-slate-950">
      <section className="mx-auto max-w-4xl rounded-3xl bg-white p-7 dark:bg-slate-900">
        <Link
          className="text-sm text-blue-700 underline"
          to={`/convocatorias/${idConvocatoria}/requisitos`}
        >
          Volver a requisitos
        </Link>
        <h1 className="mt-4 text-2xl font-semibold">
          {modo === 'view' ? 'Detalle del requisito' : 'Editar requisito'}
        </h1>
        {mensaje && (
          <p className="mt-4 text-sm text-rose-700" role="alert">
            {mensaje}
          </p>
        )}
        {modo === 'edit' && requisito && !permisos?.editar && (
          <p className="mt-4 rounded-lg bg-amber-100 p-3 text-sm text-amber-900" role="status">
            {permisos?.configurable === false
              ? 'La convocatoria publicada no permite editar sus requisitos.'
              : 'No tiene privilegio para editar requisitos.'}
          </p>
        )}
        {cargando ? (
          <p className="mt-6" role="status">
            Cargando requisito…
          </p>
        ) : requisito && permisos?.consultar ? (
          <RequisitoForm
            modo={modo}
            requisito={requisito}
            puedeEditar={permisos.editar}
            onSubmit={modo === 'edit' && permisos.editar ? guardar : undefined}
          />
        ) : null}
      </section>
    </main>
  );
};

export { RequisitoConvocatoriaPage };
