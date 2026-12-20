import { apiClient } from '../../../services/api';
import { ApiEndpoints, endpointConParametros } from '../../../services/apiEndpoints';
import type {
  ListaUsuarios,
  ListaDocentes,
  DocenteGestionado,
  PermisosUsuarios,
  PersonaDisponible,
  RolDisponible,
  UsuarioGestionado,
  ValoresDocente,
} from '../types';

interface Respuesta<T> {
  data: T;
}

let solicitudPermisosUsuarios: Promise<PermisosUsuarios> | null = null;

export const listarUsuarios = async (pagina: number): Promise<ListaUsuarios> => {
  const respuesta = await apiClient.get<ListaUsuarios>(ApiEndpoints.USUARIOS, {
    params: { page: pagina },
  });
  return respuesta.data;
};

export const listarDocentes = async (pagina: number): Promise<ListaDocentes> =>
  (await apiClient.get<ListaDocentes>(ApiEndpoints.DOCENTES, { params: { page: pagina } })).data;

export const consultarDocente = async (idPersona: number): Promise<DocenteGestionado> =>
  (
    await apiClient.get<{ data: DocenteGestionado }>(
      endpointConParametros(ApiEndpoints.DOCENTE, { idPersona }),
    )
  ).data.data;

export const registrarDocente = async (datos: ValoresDocente): Promise<void> => {
  await apiClient.post(ApiEndpoints.DOCENTES, datos);
};

export const editarDocente = async (idPersona: number, datos: ValoresDocente): Promise<void> => {
  await apiClient.put(endpointConParametros(ApiEndpoints.DOCENTE, { idPersona }), datos);
};

export const obtenerPermisosUsuarios = (): Promise<PermisosUsuarios> => {
  if (!solicitudPermisosUsuarios) {
    solicitudPermisosUsuarios = apiClient
      .get<Respuesta<PermisosUsuarios>>(ApiEndpoints.USUARIOS_PERMISOS)
      .then(({ data }) => data.data);
    void solicitudPermisosUsuarios.then(
      () => {
        solicitudPermisosUsuarios = null;
      },
      () => {
        solicitudPermisosUsuarios = null;
      },
    );
  }

  return solicitudPermisosUsuarios;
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
