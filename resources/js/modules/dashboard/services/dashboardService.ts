import { apiClient } from '../../../services/api';
import { ApiEndpoints } from '../../../services/apiEndpoints';
import type { DashboardData } from '../types';

interface Respuesta<T> {
  data: T;
}

export const consultarDashboard = async (filtros: {
  convocatoria: string;
  tipo: string;
  oferta: string;
}): Promise<DashboardData> =>
  (
    await apiClient.get<Respuesta<DashboardData>>(ApiEndpoints.DASHBOARD, {
      params: {
        convocatoria: filtros.convocatoria || undefined,
        tipo: filtros.tipo || undefined,
        oferta: filtros.oferta || undefined,
      },
    })
  ).data.data;
