import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import { fileURLToPath, URL } from 'node:url';

const resolvePath = (p) => fileURLToPath(new URL(p, import.meta.url));

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/js/storefront/app.js',
                'resources/js/panel/app.js',
            ],
            refresh: [
                'resources/views/**',
                'routes/**',
                'modules/*/routes/**',
                'lang/**',
            ],
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    resolve: {
        alias: {
            '@shared': resolvePath('./resources/js/shared'),
            '@storefront': resolvePath('./resources/js/storefront'),
            '@panel': resolvePath('./resources/js/panel'),
            '@modules': resolvePath('./modules'),
            'ziggy-js': resolvePath('./vendor/tightenco/ziggy'),
        },
    },
});
