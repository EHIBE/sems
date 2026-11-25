import { describe, expect, it, vi } from 'vite-plus/test';
import { lazyView } from './lazyView';

// The real view imports the whole @sems/ui barrel, whose cold transform can pass the timeout under a parallel run.
vi.mock('./chrome/OfflineView.vue', () => ({
    default: { name: 'OfflineView' },
}));

describe('lazyView', () => {
    it('returns the screen when its chunk loads', async () => {
        const screen = { default: { name: 'Screen' } };

        expect(await lazyView(async () => screen)()).toBe(screen);
    });

    it('falls back to the offline screen when the chunk cannot load', async () => {
        const loaded = await lazyView(async () => {
            throw new Error('Failed to fetch dynamically imported module');
        })();

        expect(loaded.default).toEqual({ name: 'OfflineView' });
    });
});
