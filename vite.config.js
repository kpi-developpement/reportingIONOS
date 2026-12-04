import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/views/utilisateur/utilisateur.css',
                'resources/views/utilisateur/utilisateur.js',
            ],
            refresh: true,
        }),
    ],
    server: {
        watch: { ignored: ['**/storage/framework/views/**', '**/vendor/**'] },
    },
});
