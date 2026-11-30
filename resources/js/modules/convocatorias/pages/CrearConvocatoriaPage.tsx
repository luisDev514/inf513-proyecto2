import { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { ApiError } from '../../../services/api';
import { ConvocatoriaForm } from '../components/ConvocatoriaForm';
import {
  obtenerPermisosConvocatoria,
  registrarConvocatoria,
} from '../services/convocatoriasService';
import type { ValoresConvocatoria } from '../esquemas';
import type { PermisosConvocatoria } from '../types';

const CrearConvocatoriaPage = () => {
  const navigate = useNavigate();
  const [permisos, setPermisos] = useState<PermisosConvocatoria | null>(null);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [cargando, setCargando] = useState(true);
  const [enviando, setEnviando] = useState(false);

  useEffect(() => {
    obtenerPermisosConvocatoria()
      .then(setPermisos)
      .catch((error: unknown) => {
        setMensaje(error instanceof Error ? error.message : 'No fue posible verificar permisos.');
      })
      .finally(() => setCargando(false));
  }, []);

  const registrar = async (valores: ValoresConvocatoria): Promise<void> => {
    setEnviando(true);
    setMensaje(null);
    try {
      const convocatoria = await registrarConvocatoria(valores);
      navigate(`/convocatorias/${convocatoria.id_convocatoria}`, { replace: true });
    } catch (error: unknown) {
      if (error instanceof ApiError && error.validationErrors) {
        throw error;
      }
      setMensaje(
        error instanceof Error ? error.message : 'No fue posible registrar la convocatoria.',
      );
    } finally {
      setEnviando(false);
    }
  };

  return (
    <main className="min-h-screen bg-slate-100 px-4 py-10 dark:bg-slate-950">
      <section className="mx-auto max-w-5xl rounded-3xl bg-white p-7 dark:bg-slate-900">
        <Link className="text-sm text-blue-700 underline" to="/convocatorias">
          Volver a convocatorias
        </Link>
        <h1 className="mt-4 text-2xl font-semibold">Nueva convocatoria</h1>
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
          <ConvocatoriaForm modo="create" onSubmit={registrar} enviando={enviando} />
        ) : permisos ? (
          <p className="mt-6" role="alert">
            No tiene privilegio para registrar convocatorias.
          </p>
        ) : null}
      </section>
    </main>
  );
};

export { CrearConvocatoriaPage };
