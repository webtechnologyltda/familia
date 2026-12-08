import {defineConfig} from 'vite';
import laravel, {refreshPaths} from 'laravel-vite-plugin'

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/familia-panel.css',
                'resources/js/app.js',
                'resources/css/camp-site.css',
                'resources/js/camp-site.js',
                'resources/js/camp-pix.js',
                'resources/js/camp-cookies.js',
            ],
            refresh: [
                ...refreshPaths,
            ]
        }),
    ],
});
