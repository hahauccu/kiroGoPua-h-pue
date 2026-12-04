import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            // scene-foundation spec (SCENE-REQ-002): stage.js mounts the three.js stage.
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/stage.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    build: {
        rollupOptions: {
            output: {
                // three.js changes rarely; a separate chunk stays cached across our own releases.
                manualChunks: { three: ['three'] },
            },
        },
        // The three.js chunk is about 530 kB minified (130 kB gzip), so the 500 kB default would always warn.
        chunkSizeWarningLimit: 800,
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
