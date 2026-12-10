import {defineConfig} from 'vite';
import laravel, {refreshPaths} from 'laravel-vite-plugin'

export default defineConfig({
    build: {
        rollupOptions: {
            preserveEntrySignatures: 'exports-only',
        },
    },
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/familia-panel.css',
                'resources/css/manual-theme.css',
                'resources/js/app.js',
                'resources/js/ledger-proof-preview.js',
                'resources/js/registration-origins.js',
                'resources/js/registration-cep-input.js',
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
