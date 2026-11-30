import { ApiEndpoints, endpointConParametros } from '../../../services/apiEndpoints';
import { apiClient } from '../../../services/api';
import type { ValoresCarrera } from '../esquemas';
import type { Carrera, PermisosCarreras, RespuestaPaginada } from '../types';

interface Respuesta<T> {
  data: T;
}

export const obtenerPermisosCarreras = async (): Promise<PermisosCarreras> => {
  const respuesta = await apiClient.get<Respuesta<PermisosCarreras>>(
    ApiEndpoints.CARRERAS_PERMISOS,
  );

  return respuesta.data.data;
};

export const listarCarreras = async (pagina: number): Promise<RespuestaPaginada<Carrera>> => {
  const respuesta = await apiClient.get<RespuestaPaginada<Carrera>>(ApiEndpoints.CARRERAS, {
    params: { page: pagina },
  });

  return respuesta.data;
};

export const registrarCarrera = async (valores: ValoresCarrera): Promise<void> => {
  await apiClient.post(ApiEndpoints.CARRERAS, valores);
};

export const editarCarrera = async (id: number, valores: ValoresCarrera): Promise<void> => {
  await apiClient.put(endpointConParametros(ApiEndpoints.CARRERA, { id }), valores);
};
