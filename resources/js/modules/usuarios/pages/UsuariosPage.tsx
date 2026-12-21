import { useCallback, useEffect, useState } from 'react';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import { Pagination } from '../../../components/Pagination';
import {
  decidirCuentaPostulante,
  listarUsuarios,
  obtenerPermisosUsuarios,
} from '../services/usuariosService';
import type { PermisosUsuarios, UsuarioGestionado } from '../types';
import { UsuariosTable } from '../components/UsuariosTable';

const UsuariosPage = () => {
  const location = useLocation();
  const navigate = useNavigate();
  const [usuarios, setUsuarios] = useState<UsuarioGestionado[]>([]);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [cargando, setCargando] = useState(true);
  const [pagina, setPagina] = useState(1);
  const [ultimaPagina, setUltimaPagina] = useState(1);
  const [permisos, setPermisos] = useState<PermisosUsuarios | null>(null);

  const cargarUsuarios = useCallback(async (): Promise<void> => {
    setCargando(true);
    try {
      const respuesta = await listarUsuarios(pagina);
      setUsuarios(respuesta.data);
      setUltimaPagina(respuesta.meta?.last_page ?? pagina);
      setMensaje(null);
    } catch (error: unknown) {
      setMensaje(error instanceof Error ? error.message : 'No fue posible cargar los usuarios.');
    } finally {
      setCargando(false);
    }
  }, [pagina]);

  const decidir = async (id: string, decision: 'Habilitado' | 'Descartado'): Promise<void> => {
    try {
      if (!window.confirm(`¿Confirma ${decision.toLowerCase()} esta cuenta?`)) return;
      await decidirCuentaPostulante(id, decision);
      setMensaje(`La cuenta fue marcada como ${decision.toLowerCase()}.`);
      await cargarUsuarios();
    } catch (error: unknown) {
      setMensaje(error instanceof Error ? error.message : 'No fue posible actualizar la cuenta.');
    }
  };

  useEffect(() => {
    void cargarUsuarios();
    obtenerPermisosUsuarios()
      .then(setPermisos)
      .catch((error: unknown) => {
        setMensaje(error instanceof Error ? error.message : 'No fue posible consultar permisos.');
      });
  }, [cargarUsuarios]);

  useEffect(() => {
    const estado = location.state as { mensaje?: string } | null;
    if (estado?.mensaje) setMensaje(estado.mensaje);
  }, [location.state]);

  return (
    <main className="page-surface">
      <section className="w-full rounded-3xl card-surface p-7">
        <header className="flex flex-wrap items-center justify-between gap-4">
          <h1 className="text-2xl font-semibold text-content-primary">Gestión de usuarios</h1>
          {permisos?.registrar && (
            <Link className="primary-button" to="/usuarios/crear">
              Nuevo usuario
            </Link>
          )}
        </header>
        {mensaje && (
          <p className="mt-4 feedback-error text-sm" role="alert">
            {mensaje}
          </p>
        )}
        {cargando ? (
          <p className="mt-6" role="status">
            Cargando usuarios…
          </p>
        ) : permisos?.listar ? (
          <>
            <UsuariosTable
              usuarios={usuarios}
              puedeConsultar={permisos.consultar}
              puedeValidar={permisos.validar}
              onConsultar={(id) => navigate(`/usuarios/${id}`)}
              onDecidir={(id, decision) => void decidir(id, decision)}
            />
            <Pagination pagina={pagina} ultimaPagina={ultimaPagina} onCambiarPagina={setPagina} />
          </>
        ) : permisos ? (
          <p className="mt-6">No tiene privilegio para listar usuarios.</p>
        ) : null}
      </section>
    </main>
  );
};

export { UsuariosPage };
