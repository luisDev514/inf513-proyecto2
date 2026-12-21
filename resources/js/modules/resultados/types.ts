export interface PermisosResultados {
  listar: boolean;
  calcular: boolean;
  publicar: boolean;
  designar: boolean;
  designaciones: boolean;
}

export interface OfertaResultado {
  id_oferta: number;
  id_convocatoria: number;
  convocatoria: string;
  publicada: boolean;
  tipo: string;
  oferta: string | null;
  plazas: number;
  designadas: number;
  pendientes: number;
  completo: boolean;
}

export interface FilaResultado {
  id_postulacion: number;
  postulante: string;
  puntaje_meritos: number | null;
  puntaje_examen: number | null;
  evaluaciones: Array<{ area: string | null; calificacion: number | null }>;
  puntaje_final: number | null;
  designada: boolean;
  id_designacion: number | null;
  puesto?: number;
}

export interface DetalleOfertaResultado {
  id_oferta: number;
  id_convocatoria: number;
  convocatoria: {
    numero: number | null;
    gestion: number | null;
    estado: string | null;
    fecha_inicio_evaluacion: string | null;
    fecha_publicacion_resultados: string | null;
    fecha_finalizacion: string | null;
  };
  tipo: 'Cátedra' | 'Sala de Cómputo';
  oferta: string | null;
  plazas: number;
  completo: boolean;
  postulaciones: FilaResultado[];
  ranking: FilaResultado[];
  empates: Array<{ puntaje: number; id_postulaciones: number[] }>;
  pendientes: FilaResultado[];
  designaciones: Array<{
    id_designacion: number;
    id_postulacion: number;
    postulante: string;
    oferta: string | null;
    puntaje_final: number | null;
    turno: string | null;
  }>;
  turnos: Array<{ id_turno: number; etiqueta: string }>;
}

export interface ListaPaginada<T> {
  data: T[];
  last_page?: number;
  meta?: { last_page: number };
}
