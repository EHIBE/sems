import { createSSRApp, defineComponent, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { describe, expect, it, vi } from 'vitest';
import { ndduBranding, snapshotFixture } from '@/components/public/fixtures';
import Ranking from './Ranking.vue';

const standingsUrl = vi.hoisted(() => vi.fn(() => '/board/standings.json'));

vi.mock('@/routes/board', () => ({
    standings: { url: standingsUrl },
}));

vi.mock('@inertiajs/vue3', () => ({
    Link: defineComponent({
        props: { href: { type: String, default: '' } },
        setup(props, { slots }) {
            return () => h('a', { href: props.href }, slots.default?.());
        },
    }),
    Head: defineComponent({
        props: { title: { type: String, default: '' } },
        setup(props, { slots }) {
            return () =>
                h(
                    'head-stub',
                    { 'data-title': props.title },
                    slots.default?.(),
                );
        },
    }),
}));

async function page(
    snapshot: unknown,
    branding: unknown = ndduBranding(),
): Promise<string> {
    return renderToString(createSSRApp(Ranking, { snapshot, branding }));
}

describe('Ranking page', () => {
    it('asks the generated route for the endpoint it polls', async () => {
        await page(null);

        expect(standingsUrl).toHaveBeenCalled();
    });

    it('titles the page and sets the share card tags from the edition', async () => {
        const markup = await page(snapshotFixture());

        expect(markup).toContain(
            'data-title="NDDU Intramurals 2026 standings"',
        );
        expect(markup).toContain('name="description"');
        expect(markup).toContain('property="og:type" content="website"');
        expect(markup).toContain(
            'property="og:title" content="NDDU Intramurals 2026 standings"',
        );
        expect(markup).toContain('property="og:description"');
        expect(markup).toContain('name="twitter:card" content="summary"');
        expect(markup).toContain('name="twitter:title"');
        expect(markup).toContain('name="twitter:description"');
        expect(markup).toContain(
            'Team standings and recently released results for NDDU Intramurals 2026.',
        );
    });

    it('uses a generic title before the first release', async () => {
        const markup = await page(null);

        expect(markup).toContain('data-title="NDDU Intramurals standings"');
        expect(markup).toContain(
            'Standings will appear after the first verified result is released',
        );
    });

    it('takes the title before the first release from the branding', async () => {
        const branding = ndduBranding();
        branding.public.title = 'City Games';
        const markup = await page(null, branding);

        expect(markup).toContain('data-title="City Games standings"');
        expect(markup).toContain('>City Games</h1>');
        expect(markup).not.toContain('NDDU Intramurals');
    });

    it('uses the generic title when the branding prop is missing or broken', async () => {
        const markup = await page(null, { public: 'nope' });

        expect(markup).toContain('data-title="Standings"');
        expect(markup).not.toContain('NDDU');
    });

    it('renders the board for a valid snapshot', async () => {
        const markup = await page(snapshotFixture());

        expect(markup).toContain('data-code="BC"');
        expect(markup).toContain('Latest results');
    });

    it('shows the empty state instead of breaking on a document it does not understand', async () => {
        const markup = await page({ standings: 'nope' });

        expect(markup).toContain(
            'Standings will appear after the first verified result is released',
        );
        expect(markup).not.toContain('data-code=');
    });

    it('points the share card at the SEMS share image with its size and text', async () => {
        const markup = await page(snapshotFixture());

        expect(markup).toMatch(
            /property="og:image" content="(?:https?:\/\/[^"]+)?\/images\/brand\/og-sems-public\.png"/,
        );
        expect(markup).toContain('property="og:image:width" content="1200"');
        expect(markup).toContain('property="og:image:height" content="630"');
        expect(markup).toContain('property="og:image:alt"');
    });
});
