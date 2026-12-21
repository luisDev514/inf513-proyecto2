import { apiClient } from '../../../services/api';
import { ApiEndpoints, endpointConParametros } from '../../../services/apiEndpoints';
import type { ValoresTurno } from '../esquemas';
import type { AulaTurno, ListaPaginada, PermisosTurnos, Turno } from '../types';

interface Respuesta<T> {
  data: T;
}

export const obtenerPermisosTurnos = async (): Promise<PermisosTurnos> => {
  const respuesta = await apiClient.get<Respuesta<PermisosTurnos>>(ApiEndpoints.TURNOS_PERMISOS);

  return respuesta.data.data;
};

export const listarTurnos = async (
  pagina: number,
  busqueda: string,
): Promise<ListaPaginada<Turno>> => {
  const respuesta = await apiClient.get<ListaPaginada<Turno>>(ApiEndpoints.TURNOS, {
    params: { page: pagina, busqueda: busqueda || undefined },
  });

  return respuesta.data;
};

export const consultarTurno = async (idTurno: number): Promise<Turno> => {
  const ruta = endpointConParametros(ApiEndpoints.TURNO, { idTurno });
  const respuesta = await apiClient.get<Respuesta<Turno>>(ruta);

  return respuesta.data.data;
};

export const listarAulasTurno = async (): Promise<AulaTurno[]> => {
  const respuesta = await apiClient.get<Respuesta<AulaTurno[]>>(ApiEndpoints.TURNOS_AULAS);
  return respuesta.data.data;
};

export const registrarTurno = async (valores: ValoresTurno): Promise<Turno> => {
  const respuesta = await apiClient.post<Respuesta<Turno>>(ApiEndpoints.TURNOS, {
    ...valores,
    id_aula: Number(valores.id_aula),
  });

  return respuesta.data.data;
};

export const editarTurno = async (idTurno: number, valores: ValoresTurno): Promise<Turno> => {
  const ruta = endpointConParametros(ApiEndpoints.TURNO, { idTurno });
  const respuesta = await apiClient.put<Respuesta<Turno>>(ruta, {
    ...valores,
    id_aula: Number(valores.id_aula),
  });

  return respuesta.data.data;
};
