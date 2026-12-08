import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// The build output (public/build) is committed: the server serves it as is and
// needs no Node. CI rebuilds and fails if the committed build is stale.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/landing.css', 'resources/js/consent.js'],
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
