import { useEffect, useState } from 'react';
import { NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom';
import { getCurrentUser, logout } from '../services/auth';
import type { AuthUser } from '../features/auth/schemas';
import { obtenerPermisosUsuarios } from '../modules/usuarios';
import { obtenerPermisosCarreras } from '../modules/carreras';
import { obtenerPermisosConvocatoria } from '../modules/convocatorias';
import { obtenerPermisosTurnos } from '../modules/turnos';
import { obtenerPermisosMisPostulaciones } from '../modules/postulaciones';
import { consultarPermisosEvaluaciones } from '../modules/evaluaciones';
import { consultarPermisosResultados } from '../modules/resultados';
import { consultarPermisosProceso } from '../modules/proceso';
import { consultarPermisosReportes } from '../modules/reportes';
import { apiClient } from '../services/api';
import { ApiEndpoints } from '../services/apiEndpoints';
import { BusquedaGlobalForm } from '../modules/busqueda';

interface ItemNavegacion {
  etiqueta: string;
  ruta: string;
  visible: boolean;
}
interface GrupoNavegacion {
  etiqueta: string;
  items: ItemNavegacion[];
}
interface PermisosRoles {
  listar: boolean;
  editar: boolean;
}
interface PermisoCatalogo {
  listar: boolean;
  registrar: boolean;
  editar: boolean;
}
type PermisosCatalogos = Record<string, PermisoCatalogo>;
type TemaIluminacion = 'day' | 'night';
type EstiloVisual = 'classic' | 'adults' | 'children';
type EscalaTexto = 100 | 112 | 125;

const leerTemaInicial = (): TemaIluminacion =>
  document.documentElement.dataset.theme === 'night' ? 'night' : 'day';

const leerEstiloInicial = (): EstiloVisual => {
  const estilo = document.documentElement.dataset.palette;
  return estilo === 'adults' || estilo === 'children' ? estilo : 'classic';
};

const leerEscalaInicial = (): EscalaTexto => {
  const escala = Number(document.documentElement.dataset.fontScale);
  return escala === 112 || escala === 125 ? escala : 100;
};

const NavegacionModulos = () => {
  const navigate = useNavigate();
  const location = useLocation();
  const [usuario, setUsuario] = useState<AuthUser | null>(null);
  const [grupos, setGrupos] = useState<GrupoNavegacion[]>([]);
  const [cargandoUsuario, setCargandoUsuario] = useState(true);
  const [tema, setTema] = useState<TemaIluminacion>(leerTemaInicial);
  const [estilo, setEstilo] = useState<EstiloVisual>(leerEstiloInicial);
  const [escalaTexto, setEscalaTexto] = useState<EscalaTexto>(leerEscalaInicial);

  useEffect(() => {
    let activo = true;
    const cargar = async (): Promise<void> => {
      try {
        const usuarioActual = await getCurrentUser();
        if (!activo) return;
        setUsuario(usuarioActual);
        const [
          usuarios,
          carreras,
          convocatorias,
          turnos,
          postulaciones,
          evaluaciones,
          resultados,
          proceso,
          reportes,
          roles,
          catalogos,
        ] = await Promise.all([
          obtenerPermisosUsuarios(),
          obtenerPermisosCarreras(),
          obtenerPermisosConvocatoria(),
          obtenerPermisosTurnos(),
          obtenerPermisosMisPostulaciones(),
          consultarPermisosEvaluaciones(),
          consultarPermisosResultados(),
          consultarPermisosProceso(),
          consultarPermisosReportes(),
          apiClient
            .get<{ data: PermisosRoles }>(ApiEndpoints.ROLES_PERMISOS)
            .then(({ data }) => data.data),
          apiClient
            .get<{ data: PermisosCatalogos }>(ApiEndpoints.CATALOGOS_PERMISOS)
            .then(({ data }) => data.data),
        ]);
        if (!activo) return;
        setGrupos([
          { etiqueta: 'GENERAL', items: [{ etiqueta: 'Inicio', ruta: '/cuenta', visible: true }] },
          {
            etiqueta: 'ADMINISTRACIÓN',
            items: [
              { etiqueta: 'Usuarios', ruta: '/usuarios', visible: usuarios.listar },
              { etiqueta: 'Docentes', ruta: '/usuarios/docentes', visible: usuarios.docentes },
              {
                etiqueta: 'Roles y privilegios',
                ruta: '/roles-privilegios',
                visible: roles.listar,
              },
            ],
          },
          {
            etiqueta: 'CATÁLOGOS',
            items: [
              { etiqueta: 'Carreras', ruta: '/carreras', visible: carreras.listar },
              {
                etiqueta: 'Materias',
                ruta: '/catalogos/materias',
                visible: Boolean(catalogos.materias?.listar),
              },
              {
                etiqueta: 'Aulas',
                ruta: '/catalogos/aulas',
                visible: Boolean(catalogos.aulas?.listar),
              },
              {
                etiqueta: 'Tipos de laboratorio',
                ruta: '/catalogos/tipos-laboratorio',
                visible: Boolean(catalogos['tipos-laboratorio']?.listar),
              },
              { etiqueta: 'Turnos', ruta: '/turnos', visible: turnos.listar },
              {
                etiqueta: 'Áreas de conocimiento',
                ruta: '/areas-conocimiento',
                visible: Boolean(catalogos['areas-conocimiento']?.listar),
              },
              {
                etiqueta: 'Tipos documentales',
                ruta: '/catalogos/tipos-documentales',
                visible: Boolean(catalogos['tipos-documentales']?.listar),
              },
              {
                etiqueta: 'Requisitos',
                ruta: '/gestion-requisitos',
                visible: convocatorias.listar,
              },
            ],
          },
          {
            etiqueta: 'CONVOCATORIAS',
            items: [
              { etiqueta: 'Convocatorias', ruta: '/convocatorias', visible: convocatorias.listar },
              {
                etiqueta: 'Ofertas de auxiliatura',
                ruta: '/gestion-ofertas',
                visible: convocatorias.listar,
              },
            ],
          },
          {
            etiqueta: 'POSTULACIONES',
            items: [
              {
                etiqueta: 'Revisión de postulaciones',
                ruta: '/postulaciones/gestion',
                visible: Boolean(postulaciones.validar),
              },
              {
                etiqueta: 'Ofertas disponibles',
                ruta: '/postulaciones/ofertas',
                visible: postulaciones.ofertas,
              },
              {
                etiqueta: 'Mis postulaciones',
                ruta: '/mis-postulaciones',
                visible: postulaciones.listar,
              },
            ],
          },
          {
            etiqueta: 'EVALUACIONES',
            items: [
              {
                etiqueta: 'Evaluaciones y avance',
                ruta: '/evaluaciones/avance',
                visible: evaluaciones.listar,
              },
              {
                etiqueta: 'Registro de méritos',
                ruta: '/evaluaciones/meritos',
                visible: evaluaciones.meritos,
              },
              {
                etiqueta: 'Asignación de evaluadores',
                ruta: '/evaluaciones/asignaciones',
                visible: evaluaciones.asignar || evaluaciones.listar,
              },
              {
                etiqueta: 'Mis evaluaciones',
                ruta: '/evaluaciones/mias',
                visible: evaluaciones.evaluador,
              },
            ],
          },
          {
            etiqueta: 'RESULTADOS',
            items: [
              { etiqueta: 'Resultados y ranking', ruta: '/resultados', visible: resultados.listar },
              {
                etiqueta: 'Designaciones',
                ruta: '/resultados/designaciones',
                visible: resultados.designaciones,
              },
              {
                etiqueta: 'Mis resultados',
                ruta: '/mis-resultados',
                visible: postulaciones.listar,
              },
            ],
          },
          {
            etiqueta: 'CONTROL Y SEGUIMIENTO',
            items: [
              { etiqueta: 'Seguimiento del proceso', ruta: '/proceso', visible: proceso.proceso },
              {
                etiqueta: 'Auditoría de calificaciones',
                ruta: '/auditoria-calificaciones',
                visible: proceso.auditoria,
              },
              { etiqueta: 'Reportes y estadísticas', ruta: '/reportes', visible: reportes },
            ],
          },
        ]);
      } catch {
        if (activo) setUsuario(null);
      } finally {
        if (activo) setCargandoUsuario(false);
      }
    };
    void cargar();
    return () => {
      activo = false;
    };
  }, []);

  const cerrarSesion = async (): Promise<void> => {
    await logout();
    navigate('/login', { replace: true });
  };

  const cambiarTema = (nuevoTema: TemaIluminacion): void => {
    document.documentElement.dataset.theme = nuevoTema;
    setTema(nuevoTema);
    try {
      localStorage.setItem('auxiliatorias-theme', nuevoTema);
    } catch {
      // La preferencia sigue activa durante esta sesión aunque el navegador bloquee el almacenamiento.
    }
  };

  const cambiarEstilo = (nuevoEstilo: EstiloVisual): void => {
    document.documentElement.dataset.palette = nuevoEstilo;
    setEstilo(nuevoEstilo);
    try {
      localStorage.setItem('auxiliatorias-palette', nuevoEstilo);
    } catch {
      // La preferencia sigue activa durante esta sesión aunque el navegador bloquee el almacenamiento.
    }
  };

  const cambiarEscalaTexto = (nuevaEscala: EscalaTexto): void => {
    document.documentElement.dataset.fontScale = String(nuevaEscala);
    document.documentElement.style.fontSize = `${nuevaEscala}%`;
    setEscalaTexto(nuevaEscala);
    try {
      localStorage.setItem('auxiliatorias-font-scale', String(nuevaEscala));
    } catch {
      // La preferencia se mantiene activa durante esta sesión.
    }
  };

  return (
    <div className="min-h-screen bg-surface-page text-content-primary">
      <header className="border-b border-line-default bg-surface-card">
        <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-4">
          <p className="font-semibold">Sistema de Gestión de Auxiliares</p>
          <div className="flex flex-wrap items-center justify-end gap-4">
            <div className="flex items-center gap-2" aria-label="Modo de iluminación">
              <button
                aria-label="Modo día"
                aria-pressed={tema === 'day'}
                className={`secondary-button min-h-10 px-3 ${tema === 'day' ? 'ring-2 ring-action' : ''}`}
                onClick={() => cambiarTema('day')}
                title="Modo día"
                type="button"
              >
                <svg aria-hidden="true" className="h-5 w-5" fill="none" viewBox="0 0 24 24">
                  <circle cx="12" cy="12" r="4" stroke="currentColor" strokeWidth="1.8" />
                  <path
                    d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"
                    stroke="currentColor"
                    strokeLinecap="round"
                    strokeWidth="1.8"
                  />
                </svg>
              </button>
              <button
                aria-label="Modo noche"
                aria-pressed={tema === 'night'}
                className={`secondary-button min-h-10 px-3 ${tema === 'night' ? 'ring-2 ring-action' : ''}`}
                onClick={() => cambiarTema('night')}
                title="Modo noche"
                type="button"
              >
                <svg aria-hidden="true" className="h-5 w-5" fill="none" viewBox="0 0 24 24">
                  <path
                    d="M20.2 15.1A8.5 8.5 0 0 1 8.9 3.8 8.6 8.6 0 1 0 20.2 15.1Z"
                    stroke="currentColor"
                    strokeLinejoin="round"
                    strokeWidth="1.8"
                  />
                </svg>
              </button>
            </div>
            <label className="flex items-center gap-2 text-sm">
              <span className="text-secondary">Estilo</span>
              <select
                aria-label="Estilo visual"
                className="field-input min-h-10 w-auto py-1"
                onChange={(event) => cambiarEstilo(event.target.value as EstiloVisual)}
                value={estilo}
              >
                <option value="classic">Clásico</option>
                <option value="adults">Adultos</option>
                <option value="children">Niños</option>
              </select>
            </label>
            {usuario && <BusquedaGlobalForm />}
            <label className="flex items-center gap-2 text-sm">
              <span className="text-secondary">Tamaño de texto</span>
              <select
                aria-label="Tamaño de texto"
                className="field-input min-h-10 w-auto py-1"
                onChange={(event) => cambiarEscalaTexto(Number(event.target.value) as EscalaTexto)}
                value={escalaTexto}
              >
                <option value={100}>Normal</option>
                <option value={112}>Grande</option>
                <option value={125}>Muy grande</option>
              </select>
            </label>
            {usuario && (
              <div className="flex items-center gap-4 text-sm">
                <span>
                  {usuario.persona.nombres} {usuario.persona.apellidos} · {usuario.rol}
                </span>
                <button
                  className="secondary-button"
                  onClick={() => void cerrarSesion()}
                  type="button"
                >
                  Cerrar sesión
                </button>
              </div>
            )}
          </div>
        </div>
      </header>
      <div className="mx-auto flex w-full max-w-7xl flex-col gap-6 px-4 py-6 md:flex-row">
        <aside className="w-full shrink-0 md:w-60">
          {cargandoUsuario ? (
            <p className="text-sm text-secondary" role="status">
              Cargando navegación…
            </p>
          ) : usuario ? (
            <nav aria-label="Navegación principal" className="space-y-2">
              {grupos
                .filter((group) => group.items.some((item) => item.visible))
                .map((group) => {
                  const visibles = group.items.filter((item) => item.visible);
                  const activo = visibles.some(
                    (item) =>
                      location.pathname === item.ruta ||
                      location.pathname.startsWith(`${item.ruta}/`),
                  );
                  return (
                    <details
                      className="rounded-lg bg-surface-card p-2"
                      key={group.etiqueta}
                      open={activo}
                    >
                      <summary className="cursor-pointer px-2 py-1 text-xs font-semibold tracking-wide text-secondary">
                        {group.etiqueta}
                      </summary>
                      <div className="mt-1 flex flex-col gap-1">
                        {visibles.map((item) => (
                          <NavLink
                            className={({ isActive }) =>
                              `rounded-lg px-3 py-2 text-sm font-medium transition ${isActive ? 'bg-action-solid text-white' : 'text-content-primary hover:bg-surface-page'}`
                            }
                            key={item.ruta}
                            to={item.ruta}
                          >
                            {item.etiqueta}
                          </NavLink>
                        ))}
                      </div>
                    </details>
                  );
                })}
            </nav>
          ) : (
            <NavLink className="text-link" to="/login">
              Iniciar sesión
            </NavLink>
          )}
        </aside>
        <div className="min-w-0 flex-1">
          <Outlet />
        </div>
      </div>
    </div>
  );
};

export { NavegacionModulos };
