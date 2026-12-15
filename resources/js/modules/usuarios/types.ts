export interface UsuarioGestionado {
  id: string;
  nombre_usuario: string;
  correo_acceso: string;
  estado: string;
  persona: { nombres: string | null; apellidos: string | null; correo: string | null };
  rol: string | null;
}

export interface PersonaDisponible {
  id_persona: number;
  numero_documento: string;
  nombres: string;
  apellidos: string;
}

export interface RolDisponible {
  id_rol: number;
  nombre: string;
}

export interface PermisosUsuarios {
  listar: boolean;
  consultar: boolean;
  registrar: boolean;
  editar: boolean;
  docentes: boolean;
  validar: boolean;
}

export interface ListaUsuarios {
  data: UsuarioGestionado[];
  meta?: { current_page: number; last_page: number };
}

export interface DocenteGestionado {
  id_persona: number;
  numero_documento: string | null;
  nombres: string | null;
  apellidos: string | null;
  correo: string | null;
  telefono: string | null;
  tiene_cuenta: boolean;
}

export interface ListaDocentes {
  data: DocenteGestionado[];
  meta?: { current_page: number; last_page: number };
}

export interface ValoresDocente {
  numero_documento: string;
  nombres: string;
  apellidos: string;
  correo: string;
  telefono: string;
}
