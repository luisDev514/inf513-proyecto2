const segmentosBase: string[] = String(import.meta.env.VITE_APP_BASE_PATH ?? '')
  .trim()
  .split('/')
  .filter(Boolean);

if (
  segmentosBase.some(
    (segmento) => segmento === '.' || segmento === '..' || !/^[A-Za-z0-9._~-]+$/.test(segmento),
  )
) {
  throw new Error('VITE_APP_BASE_PATH debe ser un prefijo de ruta válido.');
}

export const APP_BASE_PATH = segmentosBase.length ? `/${segmentosBase.join('/')}` : '';

export const conBaseDeAplicacion = (ruta: string): string =>
  `${APP_BASE_PATH}${ruta.startsWith('/') ? ruta : `/${ruta}`}`;
