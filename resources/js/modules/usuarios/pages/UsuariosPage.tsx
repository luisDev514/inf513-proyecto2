import { useCallback, useEffect, useState } from 'react';
import { Link, useLocation, useSearchParams } from 'react-router-dom';
import { Pagination } from '../../../components/Pagination';
import {
  consultarUsuario,
  decidirCuentaPostulante,
  listarUsuarios,
  obtenerPermisosUsuarios,
} from '../services/usuariosService';
import type { PermisosUsuarios, UsuarioGestionado } from '../types';
import { UsuariosTable } from '../components/UsuariosTable';

const UsuariosPage = () => {
  const location = useLocation();
  const [searchParams] = useSearchParams();
  const usuarioSolicitado = searchParams.get('detalle');
  const [usuarios, setUsuarios] = useState<UsuarioGestionado[]>([]);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [cargando, setCargando] = useState(true);
  const [detalle, setDetalle] = useState<UsuarioGestionado | null>(null);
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

  const consultar = async (id: string): Promise<void> => {
    try {
      setDetalle(await consultarUsuario(id));
    } catch (error: unknown) {
      setMensaje(error instanceof Error ? error.message : 'No fue posible consultar el usuario.');
    }
  };

  const decidir = async (id: string, decision: 'Habilitado' | 'Descartado'): Promise<void> => {
    try {
      if (!window.confirm(`¿Confirma ${decision.toLowerCase()} esta cuenta?`)) return;
      await decidirCuentaPostulante(id, decision);
      setMensaje(`La cuenta fue marcada como ${decision.toLowerCase()}.`);
      await cargarUsuarios();
      if (detalle?.id === id) setDetalle(null);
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

  useEffect(() => {
    if (!usuarioSolicitado || !permisos?.consultar) return;
    void consultarUsuario(usuarioSolicitado)
      .then(setDetalle)
      .catch((error: unknown) =>
        setMensaje(error instanceof Error ? error.message : 'No fue posible consultar el usuario.'),
      );
  }, [permisos?.consultar, usuarioSolicitado]);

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
        {detalle && (
          <aside className="mt-5 rounded-xl bg-slate-100 p-4 dark:bg-slate-800" aria-live="polite">
            Detalle: {detalle.persona.nombres} {detalle.persona.apellidos} · {detalle.correo_acceso}{' '}
            · {detalle.estado}
          </aside>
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
              onConsultar={(id) => void consultar(id)}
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
