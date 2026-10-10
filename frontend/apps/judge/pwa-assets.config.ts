import {
    defineConfig,
    minimal2023Preset,
} from '@vite-pwa/assets-generator/config';

export default defineConfig({
    headLinkOptions: {
        preset: '2023',
    },
    preset: {
        ...minimal2023Preset,
        maskable: {
            ...minimal2023Preset.maskable,
            resizeOptions: {
                ...minimal2023Preset.maskable.resizeOptions,
                background: '#0B5D33',
            },
        },
        apple: {
            ...minimal2023Preset.apple,
            resizeOptions: {
                ...minimal2023Preset.apple.resizeOptions,
                background: '#0B5D33',
            },
        },
    },
    images: ['public/icon.svg'],
});
