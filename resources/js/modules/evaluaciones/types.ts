export interface PermisosEvaluaciones {
  meritos: boolean;
  registrar_meritos: boolean;
  asignar: boolean;
  listar: boolean;
  evaluador: boolean;
  registrar: boolean;
}

export interface MeritoPostulacion {
  id_postulacion: number;
  id_postulante: number;
  postulante: string;
  id_convocatoria: number;
  convocatoria: string;
  oferta: string | null;
  puntaje_meritos: number | null;
  id_documento_meritos: number | null;
  resultados_publicados: boolean;
}

export interface OfertaEvaluacion {
  id_oferta: number;
  convocatoria: string;
  tipo: 'Cátedra' | 'Sala de Cómputo';
  descripcion: string | null;
  areas: Array<{ id_area_oferta: number; area: string | null; ponderacion: number }>;
  postulantes_habilitados: Array<{ id_postulacion: number; nombre: string }>;
}

export interface DocenteEvaluador {
  id_docente: number;
  nombre: string;
}

export interface AsignacionEvaluacion {
  id_asignacion_evaluador: number;
  id_oferta: number;
  convocatoria: string;
  oferta: string | null;
  area: string | null;
  id_area_oferta: number | null;
  titular: string;
  id_docente_titular: number;
  suplente: string | null;
  id_docente_suplente: number | null;
}

export interface EvaluacionPropia {
  asignacion: AsignacionEvaluacion;
  postulantes: Array<{
    id_postulacion: number;
    postulante: string;
    calificacion: number | null;
    id_evaluacion: number | null;
    fecha_programada: string | null;
    tiene_evidencia: boolean;
  }>;
}

export interface ListaEvaluaciones<T> {
  data: T[];
  last_page?: number;
  meta?: { last_page: number };
}
