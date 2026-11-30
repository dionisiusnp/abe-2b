import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                // Satu entry per permukaan (Section 11.7): landing tidak memuat
                // aset auth/panel, dan sebaliknya. Halaman galat memakai entry
                // sendiri supaya tetap tampil walau CSS lain bermasalah.
                'resources/css/landing.css',
                'resources/js/landing.js',
                'resources/css/auth.css',
                'resources/js/auth.js',
                'resources/css/panel.css',
                'resources/js/app.js',
                'resources/css/errors.css',
            ],
            refresh: true,
        }),
    ],
    server: {
        // IPv4 dipakai agar origin dev server tidak berupa literal IPv6,
        // yang tidak diterima Content-Security-Policy (SecurityHeaders).
        host: '127.0.0.1',
    },
});
