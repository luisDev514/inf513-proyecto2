import { mkdir, writeFile } from 'node:fs/promises';
import { rmSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import { defineConfig, type Plugin } from 'vite';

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

export default defineConfig(({ command }) => ({
  base: command === 'build' ? '/spa/' : '/',
  publicDir: false,
  plugins: [react(), tailwindcss(), spaBuildOutput(), spaDevMarker()],
  server: {
    host: '127.0.0.1',
    port: 5173,
    strictPort: true,
    origin: 'http://127.0.0.1:5173',
    cors: {
      origin: 'http://127.0.0.1:8000',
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
}));
