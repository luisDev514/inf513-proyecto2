import { apiClient } from '../../../services/api';
import { ApiEndpoints, endpointConParametros } from '../../../services/apiEndpoints';
import type {
  PermisosRequisitosConvocatoria,
  RequisitoCatalogo,
  RequisitoConvocatoria,
} from '../types';
import type { ValoresRequisitoConvocatoria } from '../esquemasRequisitos';

interface Respuesta<T> {
  data: T;
}

export const obtenerPermisosRequisitos = async (
  idConvocatoria: number,
): Promise<PermisosRequisitosConvocatoria> => {
  const ruta = endpointConParametros(ApiEndpoints.CONVOCATORIA_REQUISITOS_PERMISOS, {
    idConvocatoria,
  });
  const respuesta = await apiClient.get<Respuesta<PermisosRequisitosConvocatoria>>(ruta);

  return respuesta.data.data;
};

export const listarRequisitos = async (
  idConvocatoria: number,
): Promise<RequisitoConvocatoria[]> => {
  const ruta = endpointConParametros(ApiEndpoints.CONVOCATORIA_REQUISITOS, { idConvocatoria });
  const respuesta = await apiClient.get<Respuesta<RequisitoConvocatoria[]>>(ruta);

  return respuesta.data.data;
};

export const listarOpcionesRequisitos = async (
  idConvocatoria: number,
): Promise<RequisitoCatalogo[]> => {
  const ruta = endpointConParametros(ApiEndpoints.CONVOCATORIA_REQUISITOS_OPCIONES, {
    idConvocatoria,
  });
  const respuesta = await apiClient.get<Respuesta<RequisitoCatalogo[]>>(ruta);

  return respuesta.data.data;
};

export const consultarRequisito = async (
  idConvocatoria: number,
  idRequisito: number,
): Promise<RequisitoConvocatoria> => {
  const ruta = endpointConParametros(ApiEndpoints.CONVOCATORIA_REQUISITO, {
    idConvocatoria,
    idRequisito,
  });
  const respuesta = await apiClient.get<Respuesta<RequisitoConvocatoria>>(ruta);

  return respuesta.data.data;
};

export const registrarRequisito = async (
  idConvocatoria: number,
  valores: ValoresRequisitoConvocatoria,
): Promise<RequisitoConvocatoria> => {
  const ruta = endpointConParametros(ApiEndpoints.CONVOCATORIA_REQUISITOS, { idConvocatoria });
  const respuesta = await apiClient.post<Respuesta<RequisitoConvocatoria>>(ruta, valores);

  return respuesta.data.data;
};

export const editarRequisito = async (
  idConvocatoria: number,
  idRequisito: number,
  valores: ValoresRequisitoConvocatoria,
): Promise<RequisitoConvocatoria> => {
  const ruta = endpointConParametros(ApiEndpoints.CONVOCATORIA_REQUISITO, {
    idConvocatoria,
    idRequisito,
  });
  const respuesta = await apiClient.put<Respuesta<RequisitoConvocatoria>>(ruta, valores);

  return respuesta.data.data;
};
