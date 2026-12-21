import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ApiError } from '../../../services/api';
import { RequisitoForm } from '../components/RequisitoForm';
import {
  listarOpcionesRequisitos,
  registrarRequisito,
  obtenerPermisosRequisitos,
} from '../services/requisitosService';
import type { ValoresRequisitoConvocatoria } from '../esquemasRequisitos';
import type { PermisosRequisitosConvocatoria, RequisitoCatalogo } from '../types';

const CrearRequisitoPage = () => {
  const navigate = useNavigate();
  const { id } = useParams<{ id: string }>();
  const idConvocatoria = Number(id);
  const [permisos, setPermisos] = useState<PermisosRequisitosConvocatoria | null>(null);
  const [catalogo, setCatalogo] = useState<RequisitoCatalogo[]>([]);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [cargando, setCargando] = useState(true);

  useEffect(() => {
    if (!Number.isInteger(idConvocatoria) || idConvocatoria < 1) {
      setMensaje('El identificador de convocatoria no es válido.');
      setCargando(false);
      return;
    }

    obtenerPermisosRequisitos(idConvocatoria)
      .then(async (permisosActuales) => {
        setPermisos(permisosActuales);
        if (permisosActuales.registrar) {
          setCatalogo(await listarOpcionesRequisitos(idConvocatoria));
        }
      })
      .catch((error: unknown) => {
        setMensaje(error instanceof Error ? error.message : 'No fue posible verificar permisos.');
      })
      .finally(() => setCargando(false));
  }, [idConvocatoria]);

  const registrar = async (valores: ValoresRequisitoConvocatoria): Promise<void> => {
    setMensaje(null);
    try {
      const requisito = await registrarRequisito(idConvocatoria, valores);
      navigate(
        `/convocatorias/${idConvocatoria}/requisitos/${requisito.id_convocatoria_requisito}`,
        {
          replace: true,
        },
      );
    } catch (error: unknown) {
      if (error instanceof ApiError && error.validationErrors) {
        throw error;
      }
      setMensaje(error instanceof Error ? error.message : 'No fue posible registrar el requisito.');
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
        <h1 className="mt-4 text-2xl font-semibold">Agregar requisito a la convocatoria</h1>
        {mensaje && (
          <p className="mt-4 text-sm text-rose-700" role="alert">
            {mensaje}
          </p>
        )}
        {cargando ? (
          <p className="mt-6" role="status">
            Verificando permisos…
          </p>
        ) : permisos?.registrar ? (
          <RequisitoForm catalogo={catalogo} modo="create" onSubmit={registrar} />
        ) : permisos ? (
          <p className="mt-6" role="alert">
            No tiene privilegio para registrar requisitos en esta convocatoria.
          </p>
        ) : null}
      </section>
    </main>
  );
};

export { CrearRequisitoPage };
