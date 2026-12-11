import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/assets/sass/app.scss',
                'resources/assets/js/app.ts',
            ],
            refresh: true,
        }),
    ],
    css: {
        preprocessorOptions: {
            // scss-файлы подключают normalize-scss из node_modules
            // (раньше это работал «~» из webpack, теперь loadPaths).
            scss: {
                loadPaths: ['node_modules'],
            },
        },
    },
});
