export interface Paginated<T> {
  data: T[];
  current_page: number;
  last_page: number;
}

export interface ProcesoConvocatoria {
  id_convocatoria: number;
  numero: number;
  gestion: number;
  estado: string;
  postulaciones: number;
  postulaciones_por_estado: Record<string, number>;
  meritos: { completos: number; pendientes: number };
  evaluaciones: { completas: number; pendientes: number };
  resultados: { publicados: boolean; calculados: number };
  plazas: { total: number; designadas: number; disponibles: number };
  pendientes: string[];
  requisitos?: { total: number; por_estado: Record<string, number> };
  ofertas?: Array<{
    id_oferta: number;
    plazas: number;
    postulaciones: number;
    meritos_registrados: number;
    evaluaciones_completas: number;
    resultados_calculados: number;
    designaciones: number;
    pendientes: string[];
  }>;
}

export interface AuditoriaCalificacion {
  id_auditoria: number;
  id_evaluacion: number;
  id_postulacion: number | null;
  convocatoria: number | null;
  postulante: string;
  valor_anterior: number;
  valor_nuevo: number;
  justificacion: string;
  fecha: string;
  usuario: string | null;
}
