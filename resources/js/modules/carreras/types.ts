export interface Carrera {
  id_carrera: number;
  codigo: string | null;
  nombre: string;
}

export interface PermisosCarreras {
  listar: boolean;
  registrar: boolean;
  editar: boolean;
}

export interface RespuestaPaginada<T> {
  data: T[];
  last_page: number;
}
