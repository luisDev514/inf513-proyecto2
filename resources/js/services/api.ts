import axios, { type AxiosError } from 'axios';
import { APP_BASE_PATH } from './appBasePath';
import { ApiEndpoints } from './apiEndpoints';

export type ValidationErrors = Record<string, string[]>;

export interface ApiErrorPayload {
  message?: string;
  errors?: ValidationErrors;
}

const statusMessages: Partial<Record<number, string>> = {
  401: 'La sesión no está autenticada o ha expirado.',
  403: 'No tiene autorización para realizar esta operación.',
  419: 'La sesión o el token CSRF ya no son válidos.',
  422: 'Revise los datos ingresados.',
  500: 'Ocurrió un error interno del servidor.',
};

export class ApiError extends Error {
  constructor(
    public readonly status: number | undefined,
    message: string,
    public readonly validationErrors?: ValidationErrors,
    options?: ErrorOptions,
  ) {
    super(message, options);
    this.name = 'ApiError';
  }
}

const baseApiConfigurada = String(import.meta.env.VITE_API_BASE_URL ?? '').trim();
const esBaseApiAbsoluta = /^(?:[a-z][a-z\d+.-]*:)?\/\//i.test(baseApiConfigurada);
const rutaBaseApi = baseApiConfigurada
  ? baseApiConfigurada.startsWith('/')
    ? baseApiConfigurada
    : `/${baseApiConfigurada}`
  : '/';
const yaIncluyePrefijo =
  APP_BASE_PATH !== '' &&
  (rutaBaseApi === APP_BASE_PATH || rutaBaseApi.startsWith(`${APP_BASE_PATH}/`));
const baseUrlApi = esBaseApiAbsoluta
  ? baseApiConfigurada
  : `${yaIncluyePrefijo ? '' : APP_BASE_PATH}${rutaBaseApi}`;

export const apiClient = axios.create({
  baseURL: baseUrlApi,
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
});

export async function initializeCsrf(): Promise<void> {
  await apiClient.get(ApiEndpoints.TOKEN_CSRF);
}

apiClient.interceptors.request.use((config) => {
  config.headers.set('Accept', 'application/json');
  config.headers.set('X-Requested-With', 'XMLHttpRequest');

  return config;
});

apiClient.interceptors.response.use(
  (response) => response,
  (error: unknown) => {
    if (!axios.isAxiosError<ApiErrorPayload>(error)) {
      return Promise.reject(error);
    }

    const axiosError = error as AxiosError<ApiErrorPayload>;
    const status = axiosError.response?.status;
    const payload = axiosError.response?.data;
    const message =
      (status !== undefined && statusMessages[status]) ||
      payload?.message ||
      'No fue posible completar la solicitud.';

    return Promise.reject(
      new ApiError(status, message, status === 422 ? payload?.errors : undefined, { cause: error }),
    );
  },
);
