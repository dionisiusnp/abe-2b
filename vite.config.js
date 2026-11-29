import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                // Satu entry per permukaan (Section 11.7): landing tidak memuat
                // aset auth/panel, dan sebaliknya.
                'resources/css/landing.css',
                'resources/js/landing.js',
                'resources/css/auth.css',
                'resources/js/auth.js',
                'resources/css/panel.css',
                'resources/js/app.js',
            ],
            refresh: true,
        }),
    ],
});
