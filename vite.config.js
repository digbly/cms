import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/app.js', 'resources/js/frontend.js'],
            refresh: [
                'resources/views/**/*.blade.php',
                'modules/*/resources/views/**/*.blade.php',
                'packages/core/resources/*/views/**/*.blade.php',
            ],
        }),
        tailwindcss(),
    ],
});
