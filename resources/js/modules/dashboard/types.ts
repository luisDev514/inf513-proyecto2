export interface DashboardConvocatoria {
  id_convocatoria: number;
  numero: number | null;
  gestion: number | null;
}

export interface DashboardOferta {
  id_oferta: number;
  nombre: string | null;
  tipo: string;
}

export interface DashboardResumen {
  ofertas: number;
  plazas: number;
  postulantes_unicos: number;
  postulaciones: number;
  habilitados: number;
  rechazados: number;
  plazas_cubiertas: number;
  plazas_vacantes: number;
}

export interface DashboardData {
  opciones: {
    convocatorias: DashboardConvocatoria[];
    ofertas: DashboardOferta[];
  };
  secciones: {
    resumen: boolean;
    proceso: boolean;
    evaluaciones: boolean;
    resultados: boolean;
    designaciones: boolean;
  };
  indicadores: Partial<DashboardResumen>;
  postulaciones_por_estado: Array<{ estado: string; cantidad: number }>;
  por_tipo: Array<{ tipo: string; ofertas: number; plazas: number; postulaciones: number }>;
  proceso: {
    requisitos?: {
      revisados: number;
      pendientes: number;
      total: number;
      por_estado: Record<string, number>;
    };
    meritos?: { completos: number; pendientes: number };
    evaluaciones?: { completas: number; pendientes: number };
    resultados?: { calculados: number; publicados: number | boolean };
  };
  evaluaciones: { registradas?: number; pendientes?: number };
  resultados: { calculados?: number; publicados?: number };
  designaciones: { cubiertas?: number; vacantes?: number };
  ofertas: Array<{
    id_oferta: number;
    nombre: string;
    tipo: string;
    plazas: number;
    postulaciones: number;
    habilitados: number;
  }>;
}
