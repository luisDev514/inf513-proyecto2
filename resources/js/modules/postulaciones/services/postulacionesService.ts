import { apiClient } from '../../../services/api';
import { conBaseDeAplicacion } from '../../../services/appBasePath';
import { ApiEndpoints, endpointConParametros } from '../../../services/apiEndpoints';
import type {
  ExpedienteDigital,
  ListaPaginada,
  OfertaDisponible,
  PermisosMisPostulaciones,
  PostulacionPropia,
  PostulacionGestion,
  PostulacionGestionDetalle,
} from '../types';

interface Respuesta<T> {
  data: T;
}

export const obtenerPermisosMisPostulaciones = async (
  signal?: AbortSignal,
): Promise<PermisosMisPostulaciones> => {
  const respuesta = await apiClient.get<Respuesta<PermisosMisPostulaciones>>(
    ApiEndpoints.POSTULACIONES_PERMISOS,
    { signal },
  );
  return respuesta.data.data;
};

export const listarMisPostulaciones = async (
  pagina: number,
  signal?: AbortSignal,
): Promise<ListaPaginada<PostulacionPropia>> => {
  const respuesta = await apiClient.get<ListaPaginada<PostulacionPropia>>(
    ApiEndpoints.POSTULACIONES,
    { params: { page: pagina }, signal },
  );
  return respuesta.data;
};

export const listarOfertasDisponibles = async (
  pagina: number,
  signal?: AbortSignal,
): Promise<ListaPaginada<OfertaDisponible>> => {
  const respuesta = await apiClient.get<ListaPaginada<OfertaDisponible>>(
    ApiEndpoints.POSTULACIONES_OFERTAS,
    { params: { page: pagina }, signal },
  );
  return respuesta.data;
};

export const consultarOfertaDisponible = async (
  idOferta: number,
  signal?: AbortSignal,
): Promise<OfertaDisponible> => {
  const ruta = endpointConParametros(ApiEndpoints.POSTULACIONES_OFERTA, { idOferta });
  const respuesta = await apiClient.get<Respuesta<OfertaDisponible>>(ruta, { signal });
  return respuesta.data.data;
};

export const registrarPostulacion = async (idOferta: number): Promise<PostulacionPropia> => {
  const respuesta = await apiClient.post<Respuesta<PostulacionPropia>>(ApiEndpoints.POSTULACIONES, {
    id_oferta: idOferta,
  });
  return respuesta.data.data;
};

export const consultarExpediente = async (
  idConvocatoria: number,
  signal?: AbortSignal,
): Promise<ExpedienteDigital> => {
  const ruta = endpointConParametros(ApiEndpoints.POSTULACIONES_EXPEDIENTE, { idConvocatoria });
  const respuesta = await apiClient.get<Respuesta<ExpedienteDigital>>(ruta, { signal });
  return respuesta.data.data;
};

export const cargarDocumento = async (
  idConvocatoria: number,
  idTipoDocumento: number | undefined,
  archivo: File,
  idConvocatoriaRequisito?: number,
): Promise<void> => {
  const ruta = endpointConParametros(ApiEndpoints.POSTULACIONES_DOCUMENTOS, { idConvocatoria });
  const datos = new FormData();
  if (idTipoDocumento) datos.append('id_tipo_documento', String(idTipoDocumento));
  datos.append('archivo', archivo);
  if (idConvocatoriaRequisito) {
    datos.append('id_convocatoria_requisito', String(idConvocatoriaRequisito));
  }
  await apiClient.post(ruta, datos);
};

export const rutaArchivoDocumento = (idDocumento: number): string =>
  conBaseDeAplicacion(
    endpointConParametros(ApiEndpoints.POSTULACIONES_DOCUMENTO_ARCHIVO, { idDocumento }),
  );

export const listarPostulacionesGestion = async (params: Record<string, string | number>) => {
  const respuesta = await apiClient.get<ListaPaginada<PostulacionGestion>>(
    ApiEndpoints.POSTULACIONES_GESTION,
    { params },
  );
  return respuesta.data;
};

export const consultarPostulacionGestion = async (idPostulacion: number) => {
  const ruta = endpointConParametros(ApiEndpoints.POSTULACION_GESTION, { idPostulacion });
  const respuesta = await apiClient.get<Respuesta<PostulacionGestionDetalle>>(ruta);
  return respuesta.data.data;
};

export const revisarRequisito = async (
  idPostulacion: number,
  idVerificacion: number,
  estado: 'Observado' | 'Cumplido',
  observaciones: string,
) => {
  const ruta = endpointConParametros(ApiEndpoints.POSTULACION_REVISION_REQUISITO, {
    idPostulacion,
    idVerificacion,
  });
  await apiClient.patch(ruta, { estado, observaciones });
};

export const resolverHabilitacionPostulacion = async (idPostulacion: number) => {
  const ruta = endpointConParametros(ApiEndpoints.POSTULACION_DECISION, { idPostulacion });
  const respuesta = await apiClient.post<Respuesta<{ estado_habilitacion: string }>>(ruta);
  return respuesta.data.data;
};

export const rutaDocumentoAdministrativo = (idDocumento: number): string =>
  conBaseDeAplicacion(
    endpointConParametros(ApiEndpoints.POSTULACION_DOCUMENTO_ADMIN, { idDocumento }),
  );

export const subsanarRequisito = async (
  idPostulacion: number,
  idVerificacion: number,
  idTipoDocumento: number,
  archivo: File,
) => {
  const ruta = endpointConParametros(ApiEndpoints.POSTULACION_SUBSANACION, {
    idPostulacion,
    idVerificacion,
  });
  const datos = new FormData();
  datos.append('id_tipo_documento', String(idTipoDocumento));
  datos.append('archivo', archivo);
  const respuesta = await apiClient.post<Respuesta<{ fecha_limite_subsanacion: string }>>(
    ruta,
    datos,
  );
  return respuesta.data.data;
};
