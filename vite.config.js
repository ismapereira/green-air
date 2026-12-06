import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';
import { resolve } from 'path';

/**
 * Configuração Vite — Green Air v4.0
 * Compila Tailwind CSS v4 e Ilhas React 19 + TypeScript com manifest para o backend PHP
 */
export default defineConfig({
    plugins: [
        react(),
        tailwindcss(),
    ],
    // Desativa publicDir padrão para não conflitar com public/ do Apache/XAMPP
    publicDir: false,
    // Caminho base relativo aos assets compilados servidos pelo PHP
    base: './',
    resolve: {
        alias: {
            '@': resolve(__dirname, 'resources/ts'),
        },
    },
    server: {
        host: 'localhost',
        port: 5173,
        strictPort: true,
        cors: true,
        origin: 'http://localhost:5173',
    },
    build: {
        outDir: 'public/assets/build',
        emptyOutDir: true,
        manifest: true,
        rollupOptions: {
            input: {
                app: resolve(__dirname, 'resources/css/app.css'),
                main: resolve(__dirname, 'resources/ts/main.tsx'),
            },
            output: {
                entryFileNames: 'js/[name]-[hash].js',
                chunkFileNames: 'js/chunks/[name]-[hash].js',
                assetFileNames: (assetInfo) => {
                    const name = assetInfo.names?.[0] ?? assetInfo.name ?? '';
                    if (name.endsWith('.css')) {
                        return 'css/[name]-[hash][extname]';
                    }
                    return 'media/[name]-[hash][extname]';
                },
            },
        },
    },
});
