import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/commercial-portal.css',
                'resources/js/commercial-portal.js'
            ],
            refresh: true,
        }),
    ],
});
