import path from 'node:path';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/assets/js/app.js'],
            refresh: ['resources/views/**/*.blade.php'],
            publicDirectory: '../../public',
            buildDirectory: 'themes/default',
            hotFile: path.resolve(import.meta.dirname, '../../public/themes/default/hot'),
        }),
        tailwindcss(),
    ],
    build: {
        emptyOutDir: true,
    },
});
