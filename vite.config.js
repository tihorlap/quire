import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vitest/config';

const testing = Boolean(process.env.VITEST);

export default defineConfig({
    plugins: [
        // Tests only need the JavaScript, not the Laravel integration.
        !testing && laravel({ input: 'resources/js/app.js', refresh: true }),
        // Files in public/ keep their plain address.
        vue({ template: { transformAssetUrls: { base: null, includeAbsolute: false } } }),
        tailwindcss(),
    ],
    resolve: { alias: { '@': fileURLToPath(new URL('./resources/js', import.meta.url)) } },
    server: { watch: { ignored: ['**/storage/framework/views/**'] } },
    test: { environment: 'jsdom', include: ['tests/js/**/*.test.js'] },
});
