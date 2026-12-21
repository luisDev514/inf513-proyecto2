export interface Turno {
  id_turno: number;
  id_horario: number;
  id_aula: number;
  hora_inicio: string;
  hora_fin: string;
  aula: string;
  cantidad_ofertas: number;
  cantidad_designaciones: number;
  editable: boolean;
}

export interface AulaTurno {
  id_aula: number;
  nombre: string;
}

export interface PermisosTurnos {
  listar: boolean;
  consultar: boolean;
  registrar: boolean;
  editar: boolean;
}

export interface ListaPaginada<T> {
  data: T[];
  current_page: number;
  last_page: number;
}
