import { apiClient } from '../../../services/api';
import { ApiEndpoints, endpointConParametros } from '../../../services/apiEndpoints';
import type {
  ListaUsuarios,
  PermisosUsuarios,
  PersonaDisponible,
  RolDisponible,
  UsuarioGestionado,
} from '../types';

interface Respuesta<T> {
  data: T;
}

export const listarUsuarios = async (pagina: number): Promise<ListaUsuarios> => {
  const respuesta = await apiClient.get<ListaUsuarios>(ApiEndpoints.USUARIOS, {
    params: { page: pagina },
  });
  return respuesta.data;
};

export const obtenerPermisosUsuarios = async (): Promise<PermisosUsuarios> => {
  const respuesta = await apiClient.get<Respuesta<PermisosUsuarios>>(
    ApiEndpoints.USUARIOS_PERMISOS,
  );
  return respuesta.data.data;
};

export const listarPersonasDisponibles = async (): Promise<PersonaDisponible[]> => {
  const respuesta = await apiClient.get<Respuesta<PersonaDisponible[]>>(
    ApiEndpoints.USUARIOS_PERSONAS_DISPONIBLES,
  );
  return respuesta.data.data;
};

export const listarRolesDisponibles = async (): Promise<RolDisponible[]> => {
  const respuesta = await apiClient.get<Respuesta<RolDisponible[]>>(
    ApiEndpoints.USUARIOS_ROLES_DISPONIBLES,
  );
  return respuesta.data.data;
};

export const registrarUsuarioInstitucional = async (datos: {
  id_persona: number;
  id_rol: number;
  nombre_usuario: string;
  correo_acceso: string;
  password: string;
}): Promise<void> => {
  await apiClient.post(ApiEndpoints.USUARIOS_INSTITUCIONALES, datos);
};

export const consultarUsuario = async (id: string): Promise<UsuarioGestionado> => {
  const respuesta = await apiClient.get<Respuesta<UsuarioGestionado>>(
    endpointConParametros(ApiEndpoints.USUARIO, { id }),
  );
  return respuesta.data.data;
};

export const decidirCuentaPostulante = async (
  id: string,
  decision: 'Habilitado' | 'Descartado',
): Promise<void> => {
  await apiClient.patch(endpointConParametros(ApiEndpoints.USUARIO_DECISION_POSTULANTE, { id }), {
    decision,
  });
};
