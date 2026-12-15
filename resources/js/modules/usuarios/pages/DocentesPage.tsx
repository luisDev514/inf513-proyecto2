import { useEffect, useState } from 'react';
import { Link, useLocation } from 'react-router-dom';
import { Pagination } from '../../../components/Pagination';
import { obtenerPermisosUsuarios, listarDocentes } from '../services/usuariosService';
import type { DocenteGestionado, ListaDocentes, PermisosUsuarios } from '../types';
import { DocentesTable } from '../components/DocentesTable';

const DocentesPage = () => {
  const location = useLocation();
  const [docentes, setDocentes] = useState<DocenteGestionado[]>([]);
  const [permisos, setPermisos] = useState<PermisosUsuarios>();
  const [pagina, setPagina] = useState(1);
  const [ultimaPagina, setUltimaPagina] = useState(1);
  const [cargando, setCargando] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    let activo = true;
    setCargando(true);
    void Promise.all([obtenerPermisosUsuarios(), listarDocentes(pagina)])
      .then(([permisosActuales, respuesta]: [PermisosUsuarios, ListaDocentes]) => {
        if (!activo) return;
        setPermisos(permisosActuales);
        setDocentes(respuesta.data);
        setUltimaPagina(respuesta.meta?.last_page ?? 1);
        setError('');
      })
      .catch((cause: unknown) => {
        if (activo)
          setError(cause instanceof Error ? cause.message : 'No fue posible listar docentes.');
      })
      .finally(() => {
        if (activo) setCargando(false);
      });
    return () => {
      activo = false;
    };
  }, [pagina]);

  const mensaje = (location.state as { mensaje?: string } | null)?.mensaje;

  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex flex-wrap items-center justify-between gap-4">
          <h1 className="page-heading">Gestión de docentes</h1>
          {permisos?.registrar && (
            <Link className="primary-button" to="/usuarios/docentes/crear">
              Nuevo docente
            </Link>
          )}
        </header>
        {mensaje && (
          <p className="mt-4 feedback-success" role="status">
            {mensaje}
          </p>
        )}
        {error && (
          <p className="mt-4 feedback-error" role="alert">
            {error}
          </p>
        )}
        {cargando ? (
          <p className="mt-6" role="status">
            Cargando docentes…
          </p>
        ) : permisos?.docentes ? (
          <>
            <DocentesTable docentes={docentes} puedeEditar={permisos.editar} />
            <Pagination pagina={pagina} ultimaPagina={ultimaPagina} onCambiarPagina={setPagina} />
          </>
        ) : permisos ? (
          <p className="mt-6">No tiene privilegios para consultar el catálogo de docentes.</p>
        ) : null}
      </section>
    </main>
  );
};

export { DocentesPage };
