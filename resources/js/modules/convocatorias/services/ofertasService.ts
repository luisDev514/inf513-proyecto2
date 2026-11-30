import { ApiEndpoints, endpointConParametros } from '../../../services/apiEndpoints';
import { apiClient } from '../../../services/api';
import type {
  CatalogosOferta,
  GuardarOfertaDatos,
  OfertaConvocatoria,
  PermisosOfertas,
} from '../types';

interface Respuesta<T> {
  data: T;
}

const parametrosConvocatoria = (idConvocatoria: number) => ({ idConvocatoria });

export const obtenerPermisosOfertas = async (idConvocatoria: number): Promise<PermisosOfertas> => {
  const respuesta = await apiClient.get<Respuesta<PermisosOfertas>>(
    endpointConParametros(
      ApiEndpoints.CONVOCATORIA_OFERTAS_PERMISOS,
      parametrosConvocatoria(idConvocatoria),
    ),
  );

  return respuesta.data.data;
};

export const listarOfertas = async (idConvocatoria: number): Promise<OfertaConvocatoria[]> => {
  const respuesta = await apiClient.get<Respuesta<OfertaConvocatoria[]>>(
    endpointConParametros(
      ApiEndpoints.CONVOCATORIA_OFERTAS,
      parametrosConvocatoria(idConvocatoria),
    ),
  );

  return respuesta.data.data;
};

export const obtenerCatalogosOferta = async (idConvocatoria: number): Promise<CatalogosOferta> => {
  const respuesta = await apiClient.get<Respuesta<CatalogosOferta>>(
    endpointConParametros(
      ApiEndpoints.CONVOCATORIA_OFERTAS_OPCIONES,
      parametrosConvocatoria(idConvocatoria),
    ),
  );

  return respuesta.data.data;
};

export const consultarOferta = async (
  idConvocatoria: number,
  idOferta: number,
): Promise<OfertaConvocatoria> => {
  const respuesta = await apiClient.get<Respuesta<OfertaConvocatoria>>(
    endpointConParametros(ApiEndpoints.CONVOCATORIA_OFERTA, { idConvocatoria, idOferta }),
  );

  return respuesta.data.data;
};

export const registrarOferta = async (
  idConvocatoria: number,
  datos: GuardarOfertaDatos,
): Promise<void> => {
  await apiClient.post(
    endpointConParametros(
      ApiEndpoints.CONVOCATORIA_OFERTAS,
      parametrosConvocatoria(idConvocatoria),
    ),
    datos,
  );
};

export const editarOferta = async (
  idConvocatoria: number,
  idOferta: number,
  datos: GuardarOfertaDatos,
): Promise<void> => {
  await apiClient.put(
    endpointConParametros(ApiEndpoints.CONVOCATORIA_OFERTA, { idConvocatoria, idOferta }),
    datos,
  );
};
