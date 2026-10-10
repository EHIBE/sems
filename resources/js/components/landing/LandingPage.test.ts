import { createSSRApp } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { describe, expect, it } from 'vitest';
import { snapshotFixture } from '@/components/public/fixtures';
import { parseSnapshot } from '@/components/public/snapshot';
import LandingPage from './LandingPage.vue';

async function render(raw: unknown): Promise<string> {
    return renderToString(
        createSSRApp(LandingPage, {
            initial: parseSnapshot(raw),
            endpoint: '/board/standings.json',
            now: Date.parse('2026-12-14T16:10:00+08:00'),
        }),
    );
}

describe('LandingPage', () => {
    it('renders the navigation anchors and every section', async () => {
        const markup = await render(snapshotFixture());

        for (const id of [
            'standings',
            'results',
            'how-it-works',
            'partners',
            'faq',
        ]) {
            expect(markup).toContain(`href="#${id}"`);
            expect(markup).toContain(`id="${id}"`);
        }
        expect(markup).toContain('id="departments"');
        expect(markup).toContain('aria-expanded="false"');
    });

    it('shows the partners with logos that reserve their size', async () => {
        const markup = await render(snapshotFixture());

        for (const code of ['nddu', 'ssg', 'coa', 'tvp', 'jpg']) {
            expect(markup).toContain(`/images/brand/${code}.png`);
        }
        expect(markup).toContain('width="64"');
        expect(markup).toContain('loading="lazy"');
    });

    it('links the staff panels and the apps in the footer', async () => {
        const markup = await render(snapshotFixture());

        for (const href of [
            '/jpg',
            '/ssg',
            '/coa',
            '/tvp',
            '/volunteer',
            '/judge',
        ]) {
            expect(markup).toContain(`href="${href}"`);
        }
        expect(markup).toContain('collects no personal data');
    });

    it('keeps the empty state and the static sections without a snapshot', async () => {
        const markup = await render(null);

        expect(markup).toContain('No standings yet');
        expect(markup).toContain('How results are verified and released');
        expect(markup).not.toContain('id="departments"');
    });

    it('carries no manifest or service worker reference', async () => {
        const markup = await render(snapshotFixture());

        expect(markup).not.toContain('manifest');
        expect(markup).not.toContain('serviceWorker');
    });
});
