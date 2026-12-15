export type TipoResultadoBusqueda =
  | 'usuarios'
  | 'docentes'
  | 'carreras'
  | 'materias'
  | 'areas-conocimiento'
  | 'aulas'
  | 'tipos-laboratorio'
  | 'tipos-documentales'
  | 'requisitos'
  | 'convocatorias'
  | 'ofertas'
  | 'turnos'
  | 'postulaciones';

export interface ResultadoBusqueda {
  id: number;
  titulo: string;
  detalle: string;
  ruta: string;
}

export interface GrupoResultadosBusqueda {
  tipo: TipoResultadoBusqueda;
  etiqueta: string;
  resultados: ResultadoBusqueda[];
  hay_mas: boolean;
}

export interface RespuestaBusquedaGlobal {
  data: GrupoResultadosBusqueda[];
  meta: {
    consulta: string;
    tipo: TipoResultadoBusqueda | null;
    pagina: number | null;
    ultima_pagina: number | null;
    total: number;
  };
}
