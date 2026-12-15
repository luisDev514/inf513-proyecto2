import { apiClient } from '../../../services/api';
import { conBaseDeAplicacion } from '../../../services/appBasePath';
import { ApiEndpoints, endpointConParametros } from '../../../services/apiEndpoints';
import type {
  AsignacionEvaluacion,
  DocenteEvaluador,
  EvaluacionPropia,
  ListaEvaluaciones,
  MeritoPostulacion,
  OfertaEvaluacion,
  PermisosEvaluaciones,
} from '../types';

interface Respuesta<T> {
  data: T;
}

export const consultarPermisosEvaluaciones = async (): Promise<PermisosEvaluaciones> =>
  (await apiClient.get<Respuesta<PermisosEvaluaciones>>(ApiEndpoints.EVALUACIONES_PERMISOS)).data
    .data;

export const listarMeritos = async (page: number): Promise<ListaEvaluaciones<MeritoPostulacion>> =>
  (
    await apiClient.get<ListaEvaluaciones<MeritoPostulacion>>(ApiEndpoints.MERITOS, {
      params: { page },
    })
  ).data;

export const consultarMerito = async (idPostulacion: number): Promise<MeritoPostulacion> => {
  const path = endpointConParametros(ApiEndpoints.MERITO, { idPostulacion });
  return (await apiClient.get<Respuesta<MeritoPostulacion>>(path)).data.data;
};

export const registrarMeritos = async (
  idPostulacion: number,
  puntaje_meritos: number,
): Promise<void> => {
  const path = endpointConParametros(ApiEndpoints.MERITO, { idPostulacion });
  await apiClient.patch(path, { puntaje_meritos });
};

export const urlFormularioMeritos = (idPostulacion: number): string =>
  conBaseDeAplicacion(endpointConParametros(ApiEndpoints.MERITO_FORMULARIO, { idPostulacion }));

export const listarOfertasEvaluacion = async (): Promise<ListaEvaluaciones<OfertaEvaluacion>> =>
  (await apiClient.get<ListaEvaluaciones<OfertaEvaluacion>>(ApiEndpoints.EVALUACIONES_OFERTAS))
    .data;

export const listarDocentesEvaluadores = async (): Promise<DocenteEvaluador[]> =>
  (await apiClient.get<Respuesta<DocenteEvaluador[]>>(ApiEndpoints.EVALUADORES_DISPONIBLES)).data
    .data;

export const listarAsignaciones = async (
  page: number,
): Promise<ListaEvaluaciones<AsignacionEvaluacion>> =>
  (
    await apiClient.get<ListaEvaluaciones<AsignacionEvaluacion>>(
      ApiEndpoints.ASIGNACIONES_EVALUADOR,
      { params: { page } },
    )
  ).data;

export const crearAsignacion = async (data: {
  id_oferta: number;
  id_area_oferta: number | null;
  id_docente_titular: number;
  id_docente_suplente: number | null;
}): Promise<void> => {
  await apiClient.post(ApiEndpoints.ASIGNACIONES_EVALUADOR, data);
};

export const listarEvaluacionesPropias = async (): Promise<EvaluacionPropia[]> =>
  (await apiClient.get<Respuesta<EvaluacionPropia[]>>(ApiEndpoints.EVALUACIONES_PROPIAS)).data.data;

export const registrarCalificacion = async (
  idPostulacion: number,
  idAsignacion: number,
  calificacion: number,
  evidencia?: File,
): Promise<void> => {
  const path = endpointConParametros(ApiEndpoints.EVALUACION_CALIFICAR, {
    idPostulacion,
    idAsignacion,
  });
  const data = new FormData();
  data.append('calificacion', String(calificacion));
  if (evidencia) data.append('evidencia_examen', evidencia);
  await apiClient.post(path, data);
};

export const programarEvaluacion = async (
  idPostulacion: number,
  idAsignacion: number,
  fechaProgramada: string,
): Promise<void> => {
  const path = endpointConParametros(ApiEndpoints.EVALUACION_PROGRAMAR, {
    idPostulacion,
    idAsignacion,
  });
  await apiClient.post(path, { fecha_programada: fechaProgramada });
};

export const urlEvidenciaEvaluacion = (idEvaluacion: number): string =>
  conBaseDeAplicacion(endpointConParametros(ApiEndpoints.EVALUACION_EVIDENCIA, { idEvaluacion }));

export const consultarAvance = async (
  page: number,
): Promise<
  ListaEvaluaciones<{
    id_oferta: number;
    oferta: string | null;
    habilitados: number;
    evaluaciones_completas: number;
    pendientes: number;
  }>
> => (await apiClient.get(ApiEndpoints.EVALUACIONES_AVANCE, { params: { page } })).data;
