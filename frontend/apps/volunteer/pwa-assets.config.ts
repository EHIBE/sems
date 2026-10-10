import {
    defineConfig,
    minimal2023Preset,
} from '@vite-pwa/assets-generator/config';

const BACKGROUND = '#0B5D33';

export default defineConfig({
    headLinkOptions: {
        preset: '2023',
    },
    preset: {
        transparent: {
            sizes: [64, 192, 512],
            padding: 0.05,
            resizeOptions: { background: BACKGROUND, fit: 'contain' },
        },
        maskable: {
            ...minimal2023Preset.maskable,
            resizeOptions: {
                ...minimal2023Preset.maskable.resizeOptions,
                background: BACKGROUND,
            },
        },
        apple: {
            ...minimal2023Preset.apple,
            resizeOptions: {
                ...minimal2023Preset.apple.resizeOptions,
                background: BACKGROUND,
            },
        },
    },
    images: ['public/icon.svg'],
});
