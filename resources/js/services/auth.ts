import type { AuthUser, LoginFormValues, RegistrationFormValues, RestablecerContrasenaValues, SolicitarRecuperacionValues } from '../features/auth/schemas';
import { apiClient, initializeCsrf } from './api';
import { ApiEndpoints } from './apiEndpoints';

interface UserResponse {
  data: AuthUser;
}

interface MessageResponse {
  message: string;
}

export async function registerApplicant(values: RegistrationFormValues): Promise<MessageResponse> {
  await initializeCsrf();

  const { data } = await apiClient.post<MessageResponse>(ApiEndpoints.REGISTRO_POSTULANTE, values);

  return data;
}

export async function login(values: LoginFormValues): Promise<AuthUser> {
  await initializeCsrf();

  const { data } = await apiClient.post<UserResponse>(ApiEndpoints.INICIAR_SESION, values);

  return data.data;
}

export async function solicitarRecuperacion(values: SolicitarRecuperacionValues): Promise<string> {
  const { data } = await apiClient.post<MessageResponse>(ApiEndpoints.SOLICITAR_RECUPERACION, values);
  return data.message;
}

export async function restablecerContrasena(values: RestablecerContrasenaValues & { correo_acceso: string; token: string }): Promise<string> {
  const { data } = await apiClient.post<MessageResponse>(ApiEndpoints.RESTABLECER_CONTRASENA, values);
  return data.message;
}

export async function getCurrentUser(signal?: AbortSignal): Promise<AuthUser> {
  const { data } = await apiClient.get<UserResponse>(ApiEndpoints.USUARIO_AUTENTICADO, { signal });

  return data.data;
}

export async function logout(): Promise<void> {
  await initializeCsrf();
  await apiClient.post(ApiEndpoints.CERRAR_SESION);
}
