import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/frontend.js'],
            refresh: ['resources/views/**/*.blade.php'],
        }),
        tailwindcss(),
    ],
});
