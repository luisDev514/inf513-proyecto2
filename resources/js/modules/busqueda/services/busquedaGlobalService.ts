import { apiClient } from '../../../services/api';
import { ApiEndpoints } from '../../../services/apiEndpoints';
import type { RespuestaBusquedaGlobal, TipoResultadoBusqueda } from '../types';

export const buscarGlobalmente = async (
  consulta: string,
  tipo?: TipoResultadoBusqueda,
  pagina = 1,
): Promise<RespuestaBusquedaGlobal> => {
  const respuesta = await apiClient.get<RespuestaBusquedaGlobal>(ApiEndpoints.BUSQUEDA_GLOBAL, {
    params: { q: consulta, tipo, page: tipo ? pagina : undefined },
  });

  return respuesta.data;
};
