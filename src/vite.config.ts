import inertia from '@inertiajs/vite';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

// ADR-001: Vue 3.5, Inertia 3, TypeScript 5.9 (strict), Vite 8. Node only builds; it never runs on the server.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts'],
            refresh: true,
        }),
        inertia(),
        vue(),
        tailwindcss(),
    ],
    server: {
        host: true, // reachable from the host through the published port (infra/local/compose.yaml)
        port: 5173,
        strictPort: true,
        hmr: { host: 'localhost' },
        watch: {
            ignored: ['**/storage/framework/views/**'],
            // Bind mounts from Windows send no file events; compose sets VITE_USE_POLLING=true.
            usePolling: process.env.VITE_USE_POLLING === 'true',
        },
    },
});
