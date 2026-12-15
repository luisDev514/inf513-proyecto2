import { ApiEndpoints, endpointConParametros } from '../../../services/apiEndpoints';
import { apiClient } from '../../../services/api';
import type { ValoresConvocatoria } from '../esquemas';
import type { Convocatoria, PermisosConvocatoria } from '../types';

interface Respuesta<T> {
  data: T;
}

interface RespuestaPaginada<T> {
  data: T[];
  last_page: number;
}

export const obtenerPermisosConvocatoria = async (): Promise<PermisosConvocatoria> => {
  const respuesta = await apiClient.get<Respuesta<PermisosConvocatoria>>(
    ApiEndpoints.CONVOCATORIAS_PERMISOS,
  );

  return respuesta.data.data;
};

export const listarConvocatorias = async (
  pagina: number,
): Promise<RespuestaPaginada<Convocatoria>> => {
  const respuesta = await apiClient.get<RespuestaPaginada<Convocatoria>>(
    ApiEndpoints.CONVOCATORIAS,
    { params: { page: pagina } },
  );

  return respuesta.data;
};

export const consultarConvocatoria = async (id: number): Promise<Convocatoria> => {
  const respuesta = await apiClient.get<Respuesta<Convocatoria> | Convocatoria>(
    endpointConParametros(ApiEndpoints.CONVOCATORIA, { id }),
  );

  return 'data' in respuesta.data ? respuesta.data.data : respuesta.data;
};

export const registrarConvocatoria = async (
  valores: ValoresConvocatoria,
): Promise<Convocatoria> => {
  const datos = {
    ...valores,
    numero: Number(valores.numero),
    gestion: Number(valores.gestion),
    max_postulaciones: valores.max_postulaciones ? Number(valores.max_postulaciones) : 4,
  };

  const respuesta = await apiClient.post<{ data: Convocatoria }>(ApiEndpoints.CONVOCATORIAS, datos);

  return respuesta.data.data;
};

export const editarConvocatoria = async (
  id: number,
  valores: ValoresConvocatoria,
): Promise<Convocatoria> => {
  const respuesta = await apiClient.put<Respuesta<Convocatoria>>(
    endpointConParametros(ApiEndpoints.CONVOCATORIA, { id }),
    {
      ...valores,
      numero: Number(valores.numero),
      gestion: Number(valores.gestion),
      max_postulaciones: valores.max_postulaciones ? Number(valores.max_postulaciones) : 4,
    },
  );
  return respuesta.data.data;
};

export const publicarConvocatoria = async (idConvocatoria: number): Promise<Convocatoria> => {
  const ruta = endpointConParametros(ApiEndpoints.PUBLICAR_CONVOCATORIA, { idConvocatoria });
  const respuesta = await apiClient.post<Respuesta<Convocatoria>>(ruta);

  return respuesta.data.data;
};

export const iniciarEvaluacionConvocatoria = async (
  idConvocatoria: number,
): Promise<Convocatoria> => {
  const ruta = endpointConParametros(ApiEndpoints.INICIAR_EVALUACION_CONVOCATORIA, {
    idConvocatoria,
  });
  const respuesta = await apiClient.post<Respuesta<Convocatoria>>(ruta);

  return respuesta.data.data;
};

export const cancelarConvocatoria = async (idConvocatoria: number): Promise<Convocatoria> => {
  const ruta = endpointConParametros(ApiEndpoints.CANCELAR_CONVOCATORIA, { idConvocatoria });
  const respuesta = await apiClient.post<Respuesta<Convocatoria>>(ruta);

  return respuesta.data.data;
};
