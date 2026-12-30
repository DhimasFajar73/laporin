import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import gelap from './vite-gelap.js';

/** Kamus dimuat sebagai skrip biasa, jadi variabelnya dibungkus agar tidak bocor ke halaman. */
const bungkusBahasa = {
    name: 'bungkus-bahasa',
    generateBundle(_, berkas) {
        for (const chunk of Object.values(berkas)) {
            if (chunk.type === 'chunk' && chunk.name === 'bahasa') chunk.code = `(()=>{${chunk.code}\n})();\n`;
        }
    },
};

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/situs.css',
                'resources/css/lantai.css',
                'resources/js/situs.js',
                'resources/js/bahasa.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
        bungkusBahasa,
    ],

    // Setelah Tailwind selesai, tambahkan versi gelap semua warna.
    json: { namedExports: false },
    css: { postcss: { plugins: [gelap()] } },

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