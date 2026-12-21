import { useEffect, useState } from 'react';
import { NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom';
import { getCurrentUser, logout } from '../services/auth';
import type { AuthUser } from '../features/auth/schemas';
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
interface RespuestaPermisosNavegacion {
  privilegios: Record<string, Record<string, boolean>>;
  es_docente: boolean;
}
export interface ContextoNavegacion {
  usuario: AuthUser | null;
  cargandoUsuario: boolean;
}
type TemaIluminacion = 'day' | 'night';
type EstiloVisual = 'classic' | 'adults' | 'youth' | 'children';
type EscalaTexto = 100 | 112 | 125;
type Contraste = 'normal' | 'alto';

const leerTemaInicial = (): TemaIluminacion =>
  document.documentElement.dataset.theme === 'night' ? 'night' : 'day';

const leerEstiloInicial = (): EstiloVisual => {
  const estilo = document.documentElement.dataset.palette;
  return estilo === 'adults' || estilo === 'youth' || estilo === 'children' ? estilo : 'classic';
};

const leerContrasteInicial = (): Contraste =>
  document.documentElement.dataset.contrast === 'high' ? 'alto' : 'normal';

const leerEscalaInicial = (): EscalaTexto => {
  const escala = Number(document.documentElement.dataset.fontScale);
  return escala === 112 || escala === 125 ? escala : 100;
};

let solicitudPermisosNavegacion: Promise<RespuestaPermisosNavegacion> | null = null;

const obtenerPermisosNavegacion = (): Promise<RespuestaPermisosNavegacion> => {
  if (!solicitudPermisosNavegacion) {
    solicitudPermisosNavegacion = apiClient
      .get<{ data: RespuestaPermisosNavegacion }>(ApiEndpoints.PERMISOS_NAVEGACION)
      .then(({ data }) => data.data);
    void solicitudPermisosNavegacion.then(
      () => {
        solicitudPermisosNavegacion = null;
      },
      () => {
        solicitudPermisosNavegacion = null;
      },
    );
  }

  return solicitudPermisosNavegacion;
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
  const [contraste, setContraste] = useState<Contraste>(leerContrasteInicial);

  useEffect(() => {
    let activo = true;
    const cargar = async (): Promise<void> => {
      try {
        const [usuarioActual, permisosNavegacion] = await Promise.all([
          getCurrentUser(),
          obtenerPermisosNavegacion(),
        ]);
        if (!activo) return;
        setUsuario(usuarioActual);
        const permisos = permisosNavegacion.privilegios;
        const puede = (funcionalidad: string, accion: string): boolean =>
          permisos[funcionalidad]?.[accion] === true;
        setGrupos([
          { etiqueta: 'GENERAL', items: [{ etiqueta: 'Inicio', ruta: '/cuenta', visible: true }] },
          {
            etiqueta: 'ADMINISTRACIÓN',
            items: [
              { etiqueta: 'Usuarios', ruta: '/usuarios', visible: puede('Usuarios', 'Listar') },
              {
                etiqueta: 'Docentes',
                ruta: '/usuarios/docentes',
                visible: puede('Usuarios', 'Listar') || puede('Usuarios', 'Registrar'),
              },
              {
                etiqueta: 'Roles y privilegios',
                ruta: '/roles-privilegios',
                visible: puede('Roles', 'Listar'),
              },
            ],
          },
          {
            etiqueta: 'CATÁLOGOS',
            items: [
              { etiqueta: 'Carreras', ruta: '/carreras', visible: puede('Carreras', 'Listar') },
              {
                etiqueta: 'Materias',
                ruta: '/catalogos/materias',
                visible: puede('Materias', 'Listar'),
              },
              {
                etiqueta: 'Aulas',
                ruta: '/catalogos/aulas',
                visible: puede('Aulas', 'Listar'),
              },
              {
                etiqueta: 'Tipos de laboratorio',
                ruta: '/catalogos/tipos-laboratorio',
                visible: puede('TiposLaboratorio', 'Listar'),
              },
              { etiqueta: 'Turnos', ruta: '/turnos', visible: puede('Convocatorias', 'Listar') },
              {
                etiqueta: 'Áreas de conocimiento',
                ruta: '/areas-conocimiento',
                visible: puede('AreasConocimiento', 'Listar'),
              },
              {
                etiqueta: 'Tipos documentales',
                ruta: '/catalogos/tipos-documentales',
                visible: puede('TiposDocumentales', 'Listar'),
              },
              {
                etiqueta: 'Requisitos',
                ruta: '/catalogos/requisitos',
                visible: puede('Requisitos', 'Listar'),
              },
            ],
          },
          {
            etiqueta: 'CONVOCATORIAS',
            items: [
              {
                etiqueta: 'Convocatorias',
                ruta: '/convocatorias',
                visible: puede('Convocatorias', 'Listar'),
              },
              {
                etiqueta: 'Ofertas de auxiliatura',
                ruta: '/gestion-ofertas',
                visible: puede('Convocatorias', 'Listar'),
              },
              {
                etiqueta: 'Requisitos por convocatoria',
                ruta: '/gestion-requisitos',
                visible: puede('Convocatorias', 'Listar'),
              },
            ],
          },
          {
            etiqueta: 'POSTULACIONES',
            items: [
              {
                etiqueta: 'Revisión de postulaciones',
                ruta: '/postulaciones/gestion',
                visible: puede('Postulaciones', 'Validar'),
              },
              {
                etiqueta: 'Ofertas disponibles',
                ruta: '/postulaciones/ofertas',
                visible: puede('Postulaciones', 'Listar'),
              },
              {
                etiqueta: 'Mis postulaciones',
                ruta: '/mis-postulaciones',
                visible: puede('Postulaciones', 'Listar'),
              },
            ],
          },
          {
            etiqueta: 'EVALUACIONES',
            items: [
              {
                etiqueta: 'Evaluaciones y avance',
                ruta: '/evaluaciones/avance',
                visible: puede('Evaluaciones', 'Listar'),
              },
              {
                etiqueta: 'Registro de méritos',
                ruta: '/evaluaciones/meritos',
                visible: puede('Meritos', 'Listar'),
              },
              {
                etiqueta: 'Asignación de evaluadores',
                ruta: '/evaluaciones/asignaciones',
                visible: puede('Evaluaciones', 'Asignar') || puede('Evaluaciones', 'Listar'),
              },
              {
                etiqueta: 'Mis evaluaciones',
                ruta: '/evaluaciones/mias',
                visible: permisosNavegacion.es_docente && puede('Evaluaciones', 'Listar'),
              },
            ],
          },
          {
            etiqueta: 'RESULTADOS',
            items: [
              {
                etiqueta: 'Resultados y ranking',
                ruta: '/resultados',
                visible: puede('Resultados', 'Listar'),
              },
              {
                etiqueta: 'Designaciones',
                ruta: '/resultados/designaciones',
                visible: puede('Designaciones', 'Listar'),
              },
              {
                etiqueta: 'Mis resultados',
                ruta: '/mis-resultados',
                visible: puede('Postulaciones', 'Listar'),
              },
            ],
          },
          {
            etiqueta: 'CONTROL Y SEGUIMIENTO',
            items: [
              {
                etiqueta: 'Seguimiento del proceso',
                ruta: '/proceso',
                visible: puede('Proceso', 'Listar'),
              },
              {
                etiqueta: 'Auditoría de calificaciones',
                ruta: '/auditoria-calificaciones',
                visible: puede('Auditoria', 'Listar'),
              },
              {
                etiqueta: 'Reportes y estadísticas',
                ruta: '/reportes',
                visible: puede('Reportes', 'Listar'),
              },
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

  const cambiarContraste = (nuevoContraste: Contraste): void => {
    document.documentElement.dataset.contrast = nuevoContraste === 'alto' ? 'high' : 'normal';
    setContraste(nuevoContraste);
    try {
      localStorage.setItem('auxiliatorias-contrast', nuevoContraste);
    } catch {
      // La preferencia se mantiene activa durante esta sesión.
    }
  };

  return (
    <div className="min-h-screen bg-surface-page text-content-primary">
      <header className="border-b border-line-default bg-surface-card">
        <div className="mx-auto flex w-full max-w-[1800px] flex-wrap items-center justify-between gap-4 px-4 py-4">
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
                <option value="youth">Jóvenes</option>
                <option value="children">Niños</option>
              </select>
            </label>
            <label className="flex items-center gap-2 text-sm">
              <span className="text-secondary">Contraste</span>
              <select
                aria-label="Contraste de la interfaz"
                className="field-input min-h-10 w-auto py-1"
                onChange={(event) => cambiarContraste(event.target.value as Contraste)}
                value={contraste}
              >
                <option value="normal">Normal</option>
                <option value="alto">Alto</option>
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
      <div className="mx-auto flex w-full max-w-[1800px] flex-col gap-6 px-4 py-6 md:flex-row">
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
          <Outlet
            key={`${location.pathname}${location.search}${location.hash}`}
            context={{ usuario, cargandoUsuario } satisfies ContextoNavegacion}
          />
        </div>
      </div>
    </div>
  );
};

export { NavegacionModulos };
