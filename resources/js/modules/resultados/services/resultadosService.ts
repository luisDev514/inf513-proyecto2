import { apiClient } from '../../../services/api';
import { ApiEndpoints, endpointConParametros } from '../../../services/apiEndpoints';
import type {
  DetalleOfertaResultado,
  FilaResultado,
  ListaPaginada,
  OfertaResultado,
  PermisosResultados,
} from '../types';

interface Respuesta<T> {
  data: T;
}

export const consultarPermisosResultados = async (): Promise<PermisosResultados> =>
  (await apiClient.get<Respuesta<PermisosResultados>>(ApiEndpoints.RESULTADOS_PERMISOS)).data.data;

export const listarOfertasResultado = async (
  page: number,
): Promise<ListaPaginada<OfertaResultado>> =>
  (
    await apiClient.get<ListaPaginada<OfertaResultado>>(ApiEndpoints.RESULTADOS_OFERTAS, {
      params: { page },
    })
  ).data;

export const consultarDetalleResultado = async (
  idOferta: number,
): Promise<DetalleOfertaResultado> => {
  const path = endpointConParametros(ApiEndpoints.RESULTADOS_OFERTA, { idOferta });
  return (await apiClient.get<Respuesta<DetalleOfertaResultado>>(path)).data.data;
};

export const calcularResultadosOferta = async (
  idOferta: number,
): Promise<{ procesadas: number }> => {
  const path = endpointConParametros(ApiEndpoints.CALCULAR_RESULTADOS_OFERTA, { idOferta });
  return (await apiClient.post<Respuesta<{ procesadas: number }>>(path)).data.data;
};

export const publicarResultados = async (idConvocatoria: number): Promise<void> => {
  const path = endpointConParametros(ApiEndpoints.PUBLICAR_RESULTADOS_CONVOCATORIA, {
    idConvocatoria,
  });
  await apiClient.post(path);
};

export const finalizarProceso = async (idConvocatoria: number): Promise<void> => {
  const path = endpointConParametros(ApiEndpoints.FINALIZAR_PROCESO_CONVOCATORIA, {
    idConvocatoria,
  });
  await apiClient.post(path);
};

export const listarDesignaciones = async (
  page: number,
): Promise<ListaPaginada<DetalleOfertaResultado['designaciones'][number]>> =>
  (await apiClient.get(ApiEndpoints.DESIGNACIONES, { params: { page } })).data;

export const registrarDesignacion = async (values: {
  id_postulacion: number;
  id_oferta_turno: number | null;
  fecha_inicio?: string;
  fecha_fin?: string;
}): Promise<void> => {
  await apiClient.post(ApiEndpoints.DESIGNACIONES, values);
};

export const darDeBajaDesignacion = async (
  idDesignacion: number,
  justificacion: string,
): Promise<void> => {
  const path = endpointConParametros(ApiEndpoints.DESIGNACION, { idDesignacion });
  await apiClient.delete(path, { data: { justificacion } });
};

export const consultarResultadosPropios = async (
  page: number,
): Promise<
  ListaPaginada<
    FilaResultado & { convocatoria: string; oferta: string | null; designacion: unknown }
  >
> => (await apiClient.get(ApiEndpoints.RESULTADOS_PROPIOS, { params: { page } })).data;
