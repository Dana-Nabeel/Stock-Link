import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';
import { fileURLToPath } from 'node:url';

// ADR-0003: VITE_* values live with the other environment files, outside the repository.
const envDir = process.env.STOCKLINK_ENV_PATH;

if (!envDir) {
    throw new Error('STOCKLINK_ENV_PATH must name the folder that holds the .env file (ADR-0003).');
}

export default defineConfig(({ command }) => ({
    // While developing, the stylesheet comes from this server, and so do the fonts it names (/fonts/…, in public).
    publicDir: command === 'serve' ? 'public' : false,
    envDir,
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.jsx'],
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    resolve: {
        // Same alias as jsconfig.json, used by the shadcn/ui components: '@/lib/utils' is resources/js/lib/utils.js.
        alias: { '@': fileURLToPath(new URL('./resources/js', import.meta.url)) },
    },
    server: {
        // Not 'localhost': that can become [::1], an address no Content-Security-Policy can name (SecurityHeaders.php).
        host: '127.0.0.1',
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
}));
