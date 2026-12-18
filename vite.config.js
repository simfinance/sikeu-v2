import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import { existsSync, readdirSync } from 'node:fs';

// Semua file di resources/css/pages dan resources/js/pages otomatis menjadi input build.
// Halaman baru cukup menambah file di folder itu, lalu npm run build.
const pageFiles = (dir, extension) =>
    existsSync(dir)
        ? readdirSync(dir)
              .filter((file) => file.endsWith(extension))
              .map((file) => `${dir}/${file}`)
        : [];

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                ...pageFiles('resources/css/pages', '.css'),
                ...pageFiles('resources/js/pages', '.js'),
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});