export interface ConvocatoriaOpcion {
  id_convocatoria: number;
  numero: number;
  gestion: number;
}

export interface ReporteCu8 {
  opciones: {
    convocatorias: ConvocatoriaOpcion[];
    ofertas: Array<{ id_oferta: number; nombre: string | null; tipo: string }>;
  };
  indicadores: {
    ofertas: number;
    plazas: number;
    postulantes_unicos: number;
    postulaciones: number;
    habilitados: number;
    rechazados: number;
    plazas_cubiertas: number;
    plazas_vacantes: number;
  };
  por_tipo: Array<{ tipo: string; ofertas: number; plazas: number; postulaciones: number }>;
  postulaciones_por_estado: Array<{ estado: string; cantidad: number }>;
  evaluaciones: {
    registradas: number;
    pendientes: number;
    promedio_calificaciones_registradas: number | null;
    minimo: number | null;
    maximo: number | null;
  };
  por_materia: Array<{ id: number; nombre: string; ofertas: number; postulaciones: number }>;
  por_carrera: Array<{ id: number; nombre: string; ofertas: number; postulaciones: number }>;
  por_laboratorio: Array<{ id: number; nombre: string; ofertas: number; postulaciones: number }>;
  por_turno: Array<{
    id: number;
    hora_inicio: string | null;
    hora_fin: string | null;
    aula: string | null;
    designaciones: number;
  }>;
  ofertas_detalle: Array<{
    id_oferta: number;
    convocatoria: number;
    tipo: string;
    nombre: string | null;
    plazas: number;
    ranking_publicado: boolean;
    ranking: Array<{
      id_postulacion: number;
      postulante: string;
      puntaje_final: number;
      puesto: number;
    }>;
    empates: Array<{ puntaje: number; id_postulaciones: number[] }>;
    pendientes_evaluacion: number;
    designaciones: Array<{
      postulante: string;
      turno: number | null;
      aula: string | null;
      fecha_inicio: string | null;
      fecha_fin: string | null;
    }>;
  }>;
}
