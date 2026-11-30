import { useCallback, useEffect, useState } from 'react';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import { Pagination } from '../../../components/Pagination';
import { CarrerasTable } from '../components/CarrerasTable';
import { listarCarreras, obtenerPermisosCarreras } from '../services/carrerasService';
import type { Carrera, PermisosCarreras } from '../types';

const CarrerasPage = () => {
  const location = useLocation();
  const navigate = useNavigate();
  const [carreras, setCarreras] = useState<Carrera[]>([]);
  const [permisos, setPermisos] = useState<PermisosCarreras | null>(null);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [errorCarga, setErrorCarga] = useState<string | null>(null);
  const [cargando, setCargando] = useState(true);
  const [pagina, setPagina] = useState(1);
  const [ultimaPagina, setUltimaPagina] = useState(1);

  useEffect(() => {
    const estado = location.state as { mensaje?: string } | null;
    if (estado?.mensaje) setMensaje(estado.mensaje);
  }, [location.state]);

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

  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex flex-wrap items-center justify-between gap-4">
          <h1 className="text-2xl font-semibold text-content-primary">Gestión de carreras</h1>
          {permisos?.registrar && (
            <Link className="primary-button" to="/carreras/crear">
              Nueva carrera
            </Link>
          )}
        </header>
        {mensaje && (
          <p className="mt-4 feedback-success text-sm" role="status">
            {mensaje}
          </p>
        )}
        {errorCarga && (
          <p className="mt-4 feedback-error text-sm" role="alert">
            {errorCarga}
          </p>
        )}
        {cargando ? (
          <p className="mt-6" role="status">
            Cargando carreras…
          </p>
        ) : permisos?.listar ? (
          <>
            <CarrerasTable
              carreras={carreras}
              puedeEditar={permisos.editar}
              onEditar={(carrera) =>
                navigate(`/carreras/${carrera.id_carrera}/editar`, { state: { carrera } })
              }
            />
            <Pagination pagina={pagina} ultimaPagina={ultimaPagina} onCambiarPagina={setPagina} />
          </>
        ) : permisos ? (
          <p className="mt-6">No tiene privilegio para listar carreras.</p>
        ) : null}
      </section>
    </main>
  );
};

export { CarrerasPage };
