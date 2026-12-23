import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/main.jsx', 'resources/js/customer-quote.js'],
            refresh: true,
        }),
        react(),
    ],
    test: { include: ['resources/js/**/*.test.js'] },
    server: { watch: { ignored: ['**/storage/framework/views/**'] } },
});
