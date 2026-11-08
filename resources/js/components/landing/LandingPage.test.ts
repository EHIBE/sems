import { createSSRApp } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { describe, expect, it } from 'vitest';
import { snapshotFixture } from '@/components/public/fixtures';
import { parseSnapshot } from '@/components/public/snapshot';
import FaqSection from './FaqSection.vue';
import LandingNav from './LandingNav.vue';
import LandingPage from './LandingPage.vue';
import { NAV_LINKS } from './content';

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

        for (const id of ['standings', 'results', 'organisations', 'faq']) {
            expect(markup).toContain(`href="#${id}"`);
            expect(markup).toContain(`id="${id}"`);
        }
        expect(markup).toContain('aria-expanded="false"');
    });

    it('shows the organisations with logos that reserve their true size', async () => {
        const markup = await render(snapshotFixture());

        for (const code of ['nddu', 'ssg', 'coa', 'tvp', 'jpg']) {
            expect(markup).toContain(`/images/brand/${code}.png`);
        }
        expect(markup).toContain('Who runs the results');
        expect(markup).not.toContain('Partners');
        expect(markup.match(/width="160" height="160"/g)).toHaveLength(5);
        expect(markup).toContain('loading="lazy"');
    });

    it('lists the organisations in the order a result travels', async () => {
        const markup = await render(snapshotFixture());
        const order = [
            'Supreme Student Government',
            'Commission on Audit',
            'Release delay',
            'The Voice Publication',
            'Notre Dame of Dadiangas University',
            'Junior Programmers Group',
        ].map((name) => markup.indexOf(`>${name}<`));

        expect(order.every((at) => at > -1)).toBe(true);
        expect([...order].sort((a, b) => a - b)).toEqual(order);
        expect(markup).toContain('aria-label="The path of a result"');
    });

    it('says in one sentence how a result is verified and released', async () => {
        const markup = await render(snapshotFixture());

        expect(markup).toContain('COA alone verifies it');
        expect(markup).toContain('120 minutes by default');
        expect(markup).toContain('which SSG can change');
    });

    it('links the staff panels and the apps in the footer', async () => {
        const markup = await render(snapshotFixture());

        for (const href of [
            '/admin',
            '/organizer',
            '/tabulator',
            '/publication',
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
        expect(markup).toContain('Who runs the results');
        expect(markup).not.toContain('data-skeleton');
    });

    it('carries no manifest or service worker reference', async () => {
        const markup = await render(snapshotFixture());

        expect(markup).not.toContain('manifest');
        expect(markup).not.toContain('serviceWorker');
    });

    it('drops the results anchor until a snapshot exists', async () => {
        const markup = await render(null);

        expect(markup).not.toContain('href="#results"');
        expect(markup).toContain('href="#standings"');
        expect(markup).toContain('pub-empty-lanes');
    });

    it('places each bib along its lane by its share of the leader points', async () => {
        const markup = await render(snapshotFixture());

        expect(markup).toContain('pub-bibplate');
        expect(markup).toContain('--p:1.0000');
        expect(markup).toContain('--p:0.9741');
    });

    it('has no marquee ticker, no duplicated result list and no reveal hooks', async () => {
        const markup = await render(snapshotFixture());

        expect(markup).not.toContain('data-ticker');
        expect(markup).not.toContain('pub-ticker');
        expect(markup).not.toContain('<marquee');
        expect(markup).not.toContain('data-reveal');
        expect(markup).not.toContain('By event');
        expect(markup.match(/>Basketball</g)).toHaveLength(1);
    });

    it('keeps the page as one h1 with section titles at h2', async () => {
        const markup = await render(snapshotFixture());

        expect(markup.match(/<h1[ >]/g)).toHaveLength(1);
        expect(markup.match(/<h2[ >]/g)).toHaveLength(4);
    });
});

describe('LandingNav', () => {
    it('marks the active section for assistive technology', async () => {
        const markup = await renderToString(
            createSSRApp(LandingNav, {
                isDark: false,
                links: NAV_LINKS,
                active: 'organisations',
            }),
        );

        expect(markup.match(/aria-current="location"/g)).toHaveLength(1);
        expect(markup).toMatch(/aria-current="location"[^>]*>Who runs it/);
    });
});

describe('FaqSection', () => {
    it('renders each question as a native disclosure with its answer', async () => {
        const markup = await renderToString(createSSRApp(FaqSection));

        expect(markup.match(/<details/g)).toHaveLength(5);
        expect(markup.match(/<summary/g)).toHaveLength(5);
        expect(markup).not.toContain('<details open');
        expect(markup).toContain('Why is a result not here yet?');
        expect(markup).toContain(
            'A result appears only after COA verifies it and the release delay has passed.',
        );
    });
});
