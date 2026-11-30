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
  validar: boolean;
}

export interface ListaUsuarios {
  data: UsuarioGestionado[];
  meta?: { current_page: number; last_page: number };
}
