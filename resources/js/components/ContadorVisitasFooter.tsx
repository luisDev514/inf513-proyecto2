import { useEffect, useState } from 'react';
import { useLocation } from 'react-router-dom';
import { apiClient } from '../services/api';
import { ApiEndpoints } from '../services/apiEndpoints';

const rutasBase = new Set([
  '/',
  '/login',
  '/registro',
  '/recuperar-contrasena',
  '/restablecer-contrasena',
  '/buscar',
  '/cuenta',
  '/usuarios',
  '/roles-privilegios',
  '/mis-postulaciones',
  '/postulaciones',
  '/evaluaciones',
  '/resultados',
  '/mis-resultados',
  '/proceso',
  '/auditoria-calificaciones',
  '/reportes',
  '/catalogos',
  '/gestion-ofertas',
  '/gestion-requisitos',
  '/convocatorias',
  '/areas-conocimiento',
  '/carreras',
  '/turnos',
]);

interface RespuestaVisitas {
  ruta_base: string;
  total_visitas: number;
}

const obtenerRutaBase = (pathname: string): string | null => {
  const segmento = pathname.split('/').filter(Boolean)[0];
  const candidata = segmento ? `/${segmento}` : '/';
  return rutasBase.has(candidata) ? candidata : null;
};

const solicitudesVisitas = new Map<string, Promise<number>>();

const consultarVisitas = (rutaBase: string): Promise<number> => {
  const solicitudExistente = solicitudesVisitas.get(rutaBase);
  if (solicitudExistente) return solicitudExistente;

  const solicitud = apiClient
    .get<RespuestaVisitas>(ApiEndpoints.CONTADOR_VISITAS, { params: { ruta_base: rutaBase } })
    .then(({ data }) => data.total_visitas)
    .finally(() => solicitudesVisitas.delete(rutaBase));

  solicitudesVisitas.set(rutaBase, solicitud);
  return solicitud;
};

const ContadorVisitasFooter = () => {
  const { pathname } = useLocation();
  const [visitas, setVisitas] = useState<number | null>(null);

  useEffect(() => {
    const rutaBase = obtenerRutaBase(pathname);
    let vigente = true;

    if (!rutaBase) {
      setVisitas(null);
      return () => {
        vigente = false;
      };
    }

    setVisitas(null);
    void consultarVisitas(rutaBase)
      .then((total) => {
        if (vigente) setVisitas(total);
      })
      .catch(() => {
        if (vigente) setVisitas(null);
      });

    return () => {
      vigente = false;
    };
  }, [pathname]);

  return (
    <footer className="border-t border-slate-200 px-4 py-3 text-center text-sm text-slate-600 dark:border-slate-700 dark:text-slate-300">
      {visitas === null ? 'Visitas de esta página: —' : `Visitas de esta página: ${visitas}`}
    </footer>
  );
};

export { ContadorVisitasFooter };
