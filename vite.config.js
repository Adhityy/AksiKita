import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    base: './',
    publicDir: false,
    plugins: [
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    build: {
        target: 'es2020',
        outDir: 'public/build',
        emptyOutDir: true,
        manifest: true,
        // Bundle all CSS into entry stylesheet so XAMPP subfolder deployments never hit runtime CSS preload path issues
        cssCodeSplit: false,
        rollupOptions: {
            input: [
                'resources/css/aksikita.css',
                'resources/js/app.js',
            ],
            output: {
                manualChunks(id) {
                    if (id.includes('node_modules/leaflet')) return 'vendor-leaflet';
                    if (id.includes('node_modules/qrcode')) return 'vendor-qr';
                    if (id.includes('node_modules/vue') || id.includes('node_modules/@vue')) return 'vendor-vue';
                },
            },
        },
    },
});
