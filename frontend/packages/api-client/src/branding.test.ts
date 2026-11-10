import { describe, expect, it } from 'vite-plus/test';
import {
    BRANDING_CACHE_KEY,
    cachedBranding,
    DEFAULT_BRANDING,
    parseBranding,
    refreshBranding,
    type Branding,
    type BrandingCache,
} from './schemas/branding';
import { ndduBrandingJson } from './testing/fixtures';

function memoryCache(initial: Record<string, string> = {}): BrandingCache & {
    values: Record<string, string>;
} {
    const values = { ...initial };

    return {
        values,
        getItem: (key) => values[key] ?? null,
        setItem: (key, value) => {
            values[key] = value;
        },
    };
}

describe('parseBranding', () => {
    it('reads a valid payload', () => {
        const branding = parseBranding(ndduBrandingJson());

        expect(branding.panels.tabulator).toEqual({
            label: 'COA',
            name: 'Commission on Audit',
            description: 'Verify, correct and lock results.',
            logo_url: 'https://sems.test/branding/coa.png',
        });
        expect(branding.public.title).toBe('NDDU Intramurals');
    });

    it('falls back to the generic defaults for a malformed payload', () => {
        expect(parseBranding({ panels: 'nope' })).toEqual(DEFAULT_BRANDING);
        expect(parseBranding(null)).toEqual(DEFAULT_BRANDING);
        expect(
            parseBranding(ndduBrandingJson({ public: { title: ' ' } })),
        ).toEqual(DEFAULT_BRANDING);
    });

    it('names nothing of a deployment in the defaults', () => {
        expect(DEFAULT_BRANDING.panels.tabulator.label).toBe('Tabulator');
        expect(DEFAULT_BRANDING.panels.organizer.label).toBe('Organizer');
        expect(DEFAULT_BRANDING.public.title).toBe('Standings');
        expect(JSON.stringify(DEFAULT_BRANDING)).not.toMatch(
            /NDDU|JPG|SSG|COA|TVP/,
        );
    });
});

describe('cachedBranding', () => {
    it('reads the last value and ignores a broken or missing one', () => {
        const nddu = parseBranding(ndduBrandingJson());

        expect(
            cachedBranding(
                memoryCache({ [BRANDING_CACHE_KEY]: JSON.stringify(nddu) }),
            ),
        ).toEqual(nddu);
        expect(
            cachedBranding(memoryCache({ [BRANDING_CACHE_KEY]: '{oops' })),
        ).toEqual(DEFAULT_BRANDING);
        expect(cachedBranding(memoryCache())).toEqual(DEFAULT_BRANDING);
        expect(cachedBranding(null)).toEqual(DEFAULT_BRANDING);
        expect(
            cachedBranding({
                getItem: () => {
                    throw new Error('blocked');
                },
                setItem: () => undefined,
            }),
        ).toEqual(DEFAULT_BRANDING);
    });
});

describe('refreshBranding', () => {
    it('applies the cached value, then the fresh one, and caches it', async () => {
        const cache = memoryCache();
        const applied: Branding[] = [];
        const nddu = parseBranding(ndduBrandingJson());

        await refreshBranding(
            () => Promise.resolve(nddu),
            cache,
            (value) => applied.push(value),
        );

        expect(applied).toEqual([DEFAULT_BRANDING, nddu]);
        expect(cachedBranding(cache)).toEqual(nddu);
    });

    it('keeps the cached value when the request fails', async () => {
        const nddu = parseBranding(ndduBrandingJson());
        const cache = memoryCache({
            [BRANDING_CACHE_KEY]: JSON.stringify(nddu),
        });
        const applied: Branding[] = [];

        await refreshBranding(
            () => Promise.reject(new Error('offline')),
            cache,
            (value) => applied.push(value),
        );

        expect(applied).toEqual([nddu]);
    });

    it('still applies the fresh value when the cache cannot be written', async () => {
        const nddu = parseBranding(ndduBrandingJson());
        const applied: Branding[] = [];

        await refreshBranding(
            () => Promise.resolve(nddu),
            {
                getItem: () => null,
                setItem: () => {
                    throw new Error('quota');
                },
            },
            (value) => applied.push(value),
        );

        expect(applied).toEqual([DEFAULT_BRANDING, nddu]);
    });
});
