import { describe, expect, it } from 'vite-plus/test';
import { lazyView } from './lazyView';

describe('lazyView', () => {
    it('returns the screen when its chunk loads', async () => {
        const screen = { default: { name: 'Screen' } };

        expect(await lazyView(async () => screen)()).toBe(screen);
    });

    it('falls back to the offline screen when the chunk cannot load', async () => {
        const loaded = await lazyView(async () => {
            throw new Error('Failed to fetch dynamically imported module');
        })();

        expect(loaded.default).toBeDefined();
    }, 30_000);
});
