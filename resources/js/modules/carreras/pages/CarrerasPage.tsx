import { useCallback, useEffect, useState } from 'react';
import { CarreraForm } from '../components/CarreraForm';
import { CarrerasTable } from '../components/CarrerasTable';
import {
  editarCarrera,
  listarCarreras,
  obtenerPermisosCarreras,
  registrarCarrera,
} from '../services/carrerasService';
import { ApiError } from '../../../services/api';
import type { ValoresCarrera } from '../esquemas';
import type { Carrera, PermisosCarreras } from '../types';

const CarrerasPage = () => {
  const [carreras, setCarreras] = useState<Carrera[]>([]);
  const [permisos, setPermisos] = useState<PermisosCarreras | null>(null);
  const [edicion, setEdicion] = useState<Carrera | null>(null);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [errorCarga, setErrorCarga] = useState<string | null>(null);
  const [cargando, setCargando] = useState(true);
  const [pagina, setPagina] = useState(1);
  const [ultimaPagina, setUltimaPagina] = useState(1);

  const cargar = useCallback(async () => {
    setCargando(true);
    setErrorCarga(null);
    try {
      const nuevosPermisos = await obtenerPermisosCarreras();
      setPermisos(nuevosPermisos);
      if (!nuevosPermisos.listar) {
        setCarreras([]);
        return;
      }
      const respuesta = await listarCarreras(pagina);
      setCarreras(respuesta.data);
      setUltimaPagina(respuesta.last_page);
    } catch (error: unknown) {
      setErrorCarga(error instanceof Error ? error.message : 'No fue posible cargar las carreras.');
    } finally {
      setCargando(false);
    }
  }, [pagina]);

  useEffect(() => {
    void cargar();
  }, [cargar]);

  const guardar = async (valores: ValoresCarrera): Promise<void> => {
    try {
      if (edicion === null) await registrarCarrera(valores);
      else await editarCarrera(edicion.id_carrera, valores);
      setMensaje(edicion === null ? 'Carrera registrada.' : 'Carrera actualizada.');
      setEdicion(null);
      await cargar();
    } catch (error: unknown) {
      if (error instanceof ApiError && error.validationErrors) {
        throw error;
      }
      setErrorCarga(error instanceof Error ? error.message : 'No fue posible guardar la carrera.');
    }
  };

  return (
    <main className="min-h-screen bg-slate-100 px-4 py-10 dark:bg-slate-950">
      <section className="mx-auto max-w-4xl rounded-3xl bg-white p-7 dark:bg-slate-900">
        <h1 className="text-2xl font-semibold text-slate-950 dark:text-white">
          Gestión de carreras
        </h1>
        {mensaje && (
          <p className="mt-4 text-sm text-emerald-700" role="status">
            {mensaje}
          </p>
        )}
        {errorCarga && (
          <p className="mt-4 text-sm text-rose-700" role="alert">
            {errorCarga}
          </p>
        )}
        {permisos?.registrar && edicion === null && (
          <CarreraForm modo="create" onSubmit={guardar} />
        )}
        {edicion && permisos?.editar && (
          <CarreraForm
            modo="edit"
            nombreInicial={edicion.nombre}
            onSubmit={guardar}
            onCancel={() => setEdicion(null)}
          />
        )}
        {cargando ? (
          <p className="mt-6" role="status">
            Cargando carreras…
          </p>
        ) : permisos?.listar ? (
          <CarrerasTable
            carreras={carreras}
            pagina={pagina}
            ultimaPagina={ultimaPagina}
            puedeEditar={permisos.editar}
            onEditar={setEdicion}
            onCambiarPagina={setPagina}
          />
        ) : permisos ? (
          <p className="mt-6">No tiene privilegio para listar carreras.</p>
        ) : null}
      </section>
    </main>
  );
};

export { CarrerasPage };
