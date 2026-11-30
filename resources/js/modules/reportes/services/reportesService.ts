import { apiClient } from '../../../services/api';
import { ApiEndpoints } from '../../../services/apiEndpoints';
import type { ReporteCu8 } from '../types';

interface Respuesta<T> {
  data: T;
}

export const consultarPermisosReportes = async (): Promise<boolean> =>
  (await apiClient.get<Respuesta<{ listar: boolean }>>(ApiEndpoints.REPORTES_PERMISOS)).data.data
    .listar;

export const consultarReporte = async (filters: {
  convocatoria: string;
  tipo: string;
  oferta: string;
}): Promise<ReporteCu8> =>
  (
    await apiClient.get<Respuesta<ReporteCu8>>(ApiEndpoints.REPORTES, {
      params: {
        convocatoria: filters.convocatoria || undefined,
        tipo: filters.tipo || undefined,
        oferta: filters.oferta || undefined,
      },
    })
  ).data.data;
