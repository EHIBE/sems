import {
    defineConfig,
    minimal2023Preset,
} from '@vite-pwa/assets-generator/config';

const BACKGROUND = '#D99625';

export default defineConfig({
    headLinkOptions: {
        preset: '2023',
    },
    preset: {
        ...minimal2023Preset,
        transparent: {
            ...minimal2023Preset.transparent,
            favicons: [],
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
