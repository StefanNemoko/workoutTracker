import { defineConfig } from 'vitest/config';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';
import { fileURLToPath } from 'node:url';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    resolve: {
        alias: { '@': fileURLToPath(new URL('./resources/js', import.meta.url)) },
    },
    server: {
        host: 'localhost',
        watch: { ignored: ['**/storage/framework/views/**', '**/vendor/**'] },
    },
    test: {
        environment: 'jsdom',
        passWithNoTests: true,
        globals: true,
        setupFiles: ['resources/js/test-setup.ts'],
        include: ['resources/js/**/*.test.{ts,tsx}'],
    },
});
