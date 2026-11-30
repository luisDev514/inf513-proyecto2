import { apiClient } from '../../../services/api';
import { ApiEndpoints, endpointConParametros } from '../../../services/apiEndpoints';
import type { AuditoriaCalificacion, Paginated, ProcesoConvocatoria } from '../types';

interface Data<T> {
  data: T;
}

export const consultarPermisosProceso = async (): Promise<{
  proceso: boolean;
  auditoria: boolean;
}> => {
  const response = await apiClient.get<Data<{ proceso: boolean; auditoria: boolean }>>(
    ApiEndpoints.PROCESO_PERMISOS,
  );
  return response.data.data;
};

export const listarProceso = async (page: number): Promise<Paginated<ProcesoConvocatoria>> =>
  (
    await apiClient.get<Paginated<ProcesoConvocatoria>>(ApiEndpoints.PROCESO_CONVOCATORIAS, {
      params: { page },
    })
  ).data;

export const detalleProceso = async (id: number): Promise<ProcesoConvocatoria> =>
  (
    await apiClient.get<Data<ProcesoConvocatoria>>(
      endpointConParametros(ApiEndpoints.PROCESO_CONVOCATORIA, { convocatoria: id }),
    )
  ).data.data;

export const listarAuditorias = async (
  page: number,
  filters: { convocatoria?: string; postulacion?: string },
): Promise<Paginated<AuditoriaCalificacion>> =>
  (
    await apiClient.get<Paginated<AuditoriaCalificacion>>(ApiEndpoints.AUDITORIAS_CALIFICACIONES, {
      params: {
        page,
        convocatoria: filters.convocatoria || undefined,
        postulacion: filters.postulacion || undefined,
      },
    })
  ).data;

export const detalleAuditoria = async (id: number): Promise<AuditoriaCalificacion> =>
  (
    await apiClient.get<Data<AuditoriaCalificacion>>(
      endpointConParametros(ApiEndpoints.AUDITORIA_CALIFICACION, { auditoria: id }),
    )
  ).data.data;
