import { fileURLToPath } from 'node:url';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import { VitePWA } from 'vite-plugin-pwa';
import { defineConfig, lazyPlugins } from 'vite-plus';

const BASE = '/volunteer/';
const THEME_COLOUR = '#0B5D33';
const apiTarget = process.env['VITE_API_PROXY'] ?? 'http://127.0.0.1:8000';

export default defineConfig({
    base: BASE,
    envDir: fileURLToPath(new URL('../../../', import.meta.url)),
    plugins: lazyPlugins(() => [
        vue(),
        tailwindcss(),
        VitePWA({
            strategies: 'injectManifest',
            srcDir: 'src',
            filename: 'sw.ts',
            registerType: 'prompt',
            injectRegister: false,
            base: BASE,
            scope: BASE,
            manifest: {
                id: BASE,
                name: 'SEMS Volunteer',
                short_name: 'SEMS Volunteer',
                description:
                    'Enter and send intramurals results from the venue, online or offline.',
                lang: 'en',
                theme_color: THEME_COLOUR,
                background_color: THEME_COLOUR,
                display: 'standalone',
                orientation: 'portrait',
                scope: BASE,
                start_url: BASE,
            },
            injectManifest: {
                globPatterns: [
                    '**/*.{js,css,html,svg,png,ico,webmanifest,woff2}',
                ],
            },
            pwaAssets: {
                config: true,
                includeHtmlHeadLinks: false,
                injectThemeColor: false,
            },
            devOptions: {
                enabled: false,
            },
        }),
    ]),
    build: {
        outDir: fileURLToPath(
            new URL('../../../public/volunteer', import.meta.url),
        ),
        emptyOutDir: true,
        sourcemap: false,
        target: 'es2022',
    },
    server: {
        proxy: {
            '/api': { target: apiTarget, changeOrigin: true },
            '/broadcasting': { target: apiTarget, changeOrigin: true },
        },
    },
});
