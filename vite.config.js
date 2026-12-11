import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
<<<<<<< HEAD
            input: ['resources/css/app.css', 'resources/js/app.js'],
=======
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/barcode-scanner.js'],
>>>>>>> origin/master
            refresh: true,
        }),
        tailwindcss(),
    ],
});
