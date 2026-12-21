export interface Convocatoria {
  id_convocatoria: number;
  numero: number | null;
  gestion: number | null;
  estado: string | null;
  fecha_apertura: string | null;
  fecha_cierre: string | null;
  fecha_inicio_evaluacion: string | null;
  fecha_publicacion_resultados: string | null;
  fecha_finalizacion: string | null;
  max_postulaciones: number | null;
}

export type TipoAplicacionRequisito = 'General' | 'Cátedra' | 'Sala de Cómputo';

export interface RequisitoConvocatoria {
  id_convocatoria_requisito: number;
  id_convocatoria: number;
  id_requisito: number;
  nombre: string | null;
  descripcion: string | null;
  tipo_aplicacion: TipoAplicacionRequisito;
  tipo_acreditacion: string | null;
}

export interface RequisitoCatalogo {
  id_requisito: number;
  nombre: string;
  descripcion: string | null;
  tipo_aplicacion: TipoAplicacionRequisito | null;
  tipo_acreditacion: string | null;
}

export interface PermisosRequisitosConvocatoria {
  listar: boolean;
  consultar: boolean;
  registrar: boolean;
  editar: boolean;
  configurable: boolean;
  numero_convocatoria: number | null;
  gestion_convocatoria: number | null;
}

export interface PermisosConvocatoria {
  listar: boolean;
  consultar: boolean;
  registrar: boolean;
  publicar: boolean;
  editar: boolean;
}

export interface OfertaConvocatoria {
  id_oferta: number;
  id_convocatoria: number;
  cantidad_plazas: number;
  tipo: 'Catedra' | 'SalaComputo';
  materia?: { id_materia: number; codigo: string | null; nombre: string | null } | null;
  tipo_laboratorio?: { id_tipo_laboratorio: number; nombre: string | null } | null;
  areas?: AreaOferta[];
}

export interface AreaOferta {
  id_area_oferta: number;
  id_area_conocimiento: number;
  nombre: string | null;
  ponderacion: number;
}

export interface PermisosOfertas {
  listar: boolean;
  consultar: boolean;
  registrar: boolean;
  editar: boolean;
  configurable: boolean;
  estado_convocatoria: string | null;
  numero_convocatoria: number | null;
  gestion_convocatoria: number | null;
}

export interface CatalogosOferta {
  materias: { id_materia: number; codigo: string | null; nombre: string | null }[];
  tipos_laboratorio: { id_tipo_laboratorio: number; nombre: string | null }[];
  areas_conocimiento: { id_area_conocimiento: number; nombre: string | null }[];
}

export interface GuardarOfertaDatos {
  tipo: OfertaConvocatoria['tipo'];
  cantidad_plazas: number;
  id_materia?: number;
  id_tipo_laboratorio?: number;
  areas?: { id_area_conocimiento: number; ponderacion: number }[];
}
