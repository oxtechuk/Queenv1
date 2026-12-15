import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny, google } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/filament/admin/theme.css'],
            refresh: true,
            // Fonts are downloaded at build time and served from this server, so the
            // admin panel makes no render-blocking requests to Google Fonts.
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                    optimizedFallbacks: false,
                }),
                google('Alexandria', {
                    weights: [400, 500, 600, 700],
                    subsets: ['arabic', 'latin'],
                    preload: [{ weights: [400, 600], subsets: ['arabic'] }],
                    optimizedFallbacks: false,
                }),
                google('Manrope', {
                    weights: [400, 500, 600, 700],
                    subsets: ['latin'],
                    preload: false,
                    optimizedFallbacks: false,
                }),
                google('Cormorant Garamond', {
                    weights: [600],
                    subsets: ['latin'],
                    preload: false,
                    optimizedFallbacks: false,
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
