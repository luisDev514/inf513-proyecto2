import { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { ConvocatoriasTable } from '../components/ConvocatoriasTable';
import { listarConvocatorias, obtenerPermisosConvocatoria } from '../services/convocatoriasService';
import type { Convocatoria, PermisosConvocatoria } from '../types';

const ConvocatoriasPage = () => {
  const [convocatorias, setConvocatorias] = useState<Convocatoria[]>([]);
  const [permisos, setPermisos] = useState<PermisosConvocatoria | null>(null);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [cargando, setCargando] = useState(true);
  const [pagina, setPagina] = useState(1);
  const [ultimaPagina, setUltimaPagina] = useState(1);

  const cargar = useCallback(async (): Promise<void> => {
    setCargando(true);
    try {
      const nuevosPermisos = await obtenerPermisosConvocatoria();
      setPermisos(nuevosPermisos);
      if (!nuevosPermisos.listar) {
        setConvocatorias([]);
        return;
      }

      const respuesta = await listarConvocatorias(pagina);
      setConvocatorias(respuesta.data);
      setUltimaPagina(respuesta.last_page);
      setMensaje(null);
    } catch (error: unknown) {
      setMensaje(error instanceof Error ? error.message : 'No fue posible cargar convocatorias.');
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
        <div className="flex flex-wrap items-start justify-between gap-4">
          <div>
            <h1 className="text-2xl font-semibold">Convocatorias</h1>
            <p className="mt-2 text-sm text-slate-600 dark:text-slate-300">
              Consulta y administra las convocatorias de auxiliatura.
            </p>
          </div>
          <div className="flex flex-wrap gap-3">
            {(permisos?.registrar || permisos?.editar) && (
              <Link className="secondary-button" to="/areas-conocimiento">
                Áreas de conocimiento
              </Link>
            )}
            {permisos?.registrar && (
              <Link className="primary-button" to="/convocatorias/crear">
                Nueva convocatoria
              </Link>
            )}
          </div>
        </div>

        {mensaje && (
          <p className="mt-4 text-sm text-rose-700" role="alert">
            {mensaje}
          </p>
        )}
        {cargando ? (
          <p className="mt-6" role="status">
            Cargando convocatorias…
          </p>
        ) : permisos?.listar ? (
          <ConvocatoriasTable
            convocatorias={convocatorias}
            pagina={pagina}
            ultimaPagina={ultimaPagina}
            puedeConsultar={permisos.consultar}
            puedeEditar={permisos.editar}
            puedeRegistrar={permisos.registrar}
            onCambiarPagina={setPagina}
          />
        ) : permisos ? (
          <p className="mt-6">No tiene privilegio para listar convocatorias.</p>
        ) : null}
      </section>
    </main>
  );
};

export { ConvocatoriasPage };
