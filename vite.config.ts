import { mkdir, writeFile } from 'node:fs/promises';
import { rmSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import { defineConfig, loadEnv, type Plugin } from 'vite';

const projectRoot = fileURLToPath(new URL('.', import.meta.url));
const outputDirectory = resolve(projectRoot, 'public/spa');
const hotFile = resolve(outputDirectory, 'hot');

function spaBuildOutput(): Plugin {
  return {
    name: 'spa-build-output',
    enforce: 'post',
    generateBundle(_options, bundle) {
      const htmlEntry = Object.values(bundle).find(
        (output) => output.type === 'asset' && output.fileName === 'resources/spa/index.html',
      );

      if (htmlEntry?.type === 'asset') {
        delete bundle[htmlEntry.fileName];
        htmlEntry.fileName = 'index.html';
        bundle[htmlEntry.fileName] = htmlEntry;
      }
    },
  };
}

function spaDevMarker(): Plugin {
  return {
    name: 'spa-dev-marker',
    configureServer(server) {
      const clearMarker = () => rmSync(hotFile, { force: true });

      clearMarker();
      process.once('exit', clearMarker);
      process.once('SIGINT', clearMarker);
      process.once('SIGTERM', clearMarker);
      server.httpServer?.once('listening', async () => {
        await mkdir(dirname(hotFile), { recursive: true });
        await writeFile(hotFile, 'http://127.0.0.1:5173', 'utf8');
      });

      server.httpServer?.once('close', clearMarker);
    },
  };
}

function spaDevFallback(): Plugin {
  return {
    name: 'spa-dev-fallback',
    configureServer(server) {
      server.middlewares.use((request, _response, next) => {
        const ruta = request.url?.split('?')[0] ?? '/';
        const esInterfaz = !(
          ruta.startsWith('/api/') ||
          ruta === '/api' ||
          ruta.startsWith('/sanctum/') ||
          ruta.startsWith('/resources/') ||
          ruta.startsWith('/@') ||
          ruta.startsWith('/spa/') ||
          /\.[^/]+$/.test(ruta)
        );

        if (
          request.method === 'GET' &&
          esInterfaz &&
          request.headers.accept?.includes('text/html')
        ) {
          request.url = '/resources/spa/index.html';
        }

        next();
      });
    },
  };
}

function normalizeBasePath(value: string | undefined): string {
  const segments = (value ?? '').trim().split('/').filter(Boolean);

  if (
    segments.some(
      (segment) => segment === '.' || segment === '..' || !/^[A-Za-z0-9._~-]+$/.test(segment),
    )
  ) {
    throw new Error('VITE_APP_BASE_PATH debe ser un prefijo de ruta válido.');
  }

  return segments.length ? `/${segments.join('/')}` : '';
}

export default defineConfig(({ command, mode }) => {
  const env = loadEnv(mode, projectRoot, 'VITE_');
  const appBasePath = normalizeBasePath(env.VITE_APP_BASE_PATH);

  return {
    base: command === 'build' ? `${appBasePath}/spa/` : '/',
    publicDir: false,
    plugins: [react(), tailwindcss(), spaBuildOutput(), spaDevMarker(), spaDevFallback()],
    server: {
      host: '127.0.0.1',
      port: 5173,
      strictPort: true,
      origin: 'http://127.0.0.1:5173',
      cors: {
        origin: ['http://localhost:8000', 'http://127.0.0.1:8000'],
      },
      proxy: {
        '/api': { target: 'http://127.0.0.1:8000', changeOrigin: false },
        '/login': { target: 'http://127.0.0.1:8000', changeOrigin: false },
        '/logout': { target: 'http://127.0.0.1:8000', changeOrigin: false },
        '/sanctum': { target: 'http://127.0.0.1:8000', changeOrigin: false },
      },
      fs: {
        allow: [projectRoot],
      },
    },
    build: {
      outDir: outputDirectory,
      emptyOutDir: true,
      assetsDir: 'assets',
      manifest: true,
      rollupOptions: {
        input: {
          index: resolve(projectRoot, 'resources/spa/index.html'),
        },
      },
    },
  };
});
