import { cp } from 'node:fs/promises';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/partida-pdf.js'],
            refresh: true,
        }),
        tailwindcss(),
        {
            name: 'partida-pdf-recursos',
            apply: 'build',
            async closeBundle() {
                for (const carpeta of ['cmaps', 'standard_fonts', 'wasm']) {
                    await cp('node_modules/pdfjs-dist/' + carpeta, 'public/build/pdf-recursos/' + carpeta, { recursive: true });
                }
            },
        },
    ],
    build: {
        rollupOptions: { preserveEntrySignatures: 'exports-only' },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
