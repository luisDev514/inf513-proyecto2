export interface PostulacionPropia {
  id_postulacion: number;
  estado_habilitacion: string | null;
  fecha_habilitacion: string | null;
  convocatoria: {
    id_convocatoria: number | null;
    numero: number | null;
    gestion: number | null;
  };
  oferta: {
    id_oferta: number | null;
    cantidad_plazas: number | null;
    tipo: 'Cátedra' | 'Sala de Cómputo' | null;
    materia: string | null;
    tipo_laboratorio: string | null;
  };
}

export interface ListaPaginada<T> {
  data: T[];
  current_page?: number;
  last_page?: number;
  meta?: { current_page: number; last_page: number };
}

export interface PermisosMisPostulaciones {
  listar: boolean;
  registrar: boolean;
  ofertas: boolean;
  validar?: boolean;
}

export interface TipoDocumentoPostulacion {
  id_tipo_documento: number;
  nombre: string;
  descripcion: string | null;
}

export interface RequisitoOferta {
  id_convocatoria_requisito: number;
  nombre: string | null;
  descripcion: string | null;
  tipo_acreditacion: string | null;
}

export interface OfertaDisponible {
  id_oferta: number;
  id_convocatoria: number;
  numero_convocatoria: number | null;
  gestion: number | null;
  max_postulaciones: number;
  postulaciones_registradas?: number;
  tipo: 'Cátedra' | 'Sala de Cómputo';
  descripcion: string | null;
  cantidad_plazas: number;
  requisitos?: RequisitoOferta[];
  tipo_documento_meritos?: Pick<TipoDocumentoPostulacion, 'id_tipo_documento' | 'nombre'> | null;
  formulario_meritos_cargado?: boolean;
  tipos_documento?: TipoDocumentoPostulacion[];
  documentos_cargados?: number[];
}

export interface DocumentoExpediente {
  id_documento: number;
  id_tipo_documento: number;
  tipo: string | null;
  descripcion: string | null;
  fecha_carga: string | null;
}

export interface RequisitoExpediente extends RequisitoOferta {
  id_verificacion: number;
  estado: 'Observado' | 'Cumplido' | string | null;
  observaciones: string | null;
  fecha_limite_subsanacion: string | null;
  documentos: DocumentoExpediente[];
}

export interface PostulacionExpediente {
  id_postulacion: number;
  oferta: { tipo: string };
  requisitos: RequisitoExpediente[];
}

export interface PostulacionGestion {
  id_postulacion: number;
  postulante: string;
  convocatoria: { id: number | null; numero: number | null; gestion: number | null };
  oferta: { id: number | null; descripcion: string | null };
  estado_habilitacion: string | null;
  estado_requisitos: string;
}

export interface PostulacionGestionDetalle extends PostulacionGestion {
  requisitos: Array<RequisitoExpediente & { fecha_verificacion: string | null }>;
}

export interface ExpedienteDigital {
  convocatoria: {
    id_convocatoria: number;
    numero: number | null;
    gestion: number | null;
    fecha_inicio_evaluacion: string | null;
  };
  tipos_documento: TipoDocumentoPostulacion[];
  documentos: DocumentoExpediente[];
  postulaciones: PostulacionExpediente[];
}
