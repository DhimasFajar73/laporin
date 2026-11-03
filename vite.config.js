import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],

    server: {
        // Host & port default
        host: '127.0.0.1',
        port: 5173,

        // HMR (Hot Module Replacement) — agar WebSocket tidak error
        hmr: {
            host: '127.0.0.1',
        },

        watch: {
            // Abaikan folder blade cache Laravel
            ignored: [
                '**/storage/framework/views/**',
                '**/storage/logs/**',
                '**/storage/framework/cache/**',
                '**/storage/framework/sessions/**',
            ],
        },
    },
});