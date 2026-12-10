import { createSSRApp } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { describe, expect, it } from 'vitest';
import { ndduBranding, snapshotFixture } from '@/components/public/fixtures';
import { parseSnapshot } from '@/components/public/snapshot';
import { parseSlides } from '@/components/public/tvSlides';
import { DEFAULT_PAGE_BRANDING, parsePageBranding } from './branding';
import FaqSection from './FaqSection.vue';
import LandingNav from './LandingNav.vue';
import LandingPage from './LandingPage.vue';
import { NAV_LINKS } from './content';

async function render(
    raw: unknown,
    branding = ndduBranding(),
): Promise<string> {
    return renderToString(
        createSSRApp(LandingPage, {
            initial: parseSnapshot(raw),
            endpoint: '/board/standings.json',
            branding,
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
            expect(markup).toContain(`https://sems.test/branding/${code}.png`);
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
        expect(markup).toContain('only after the release delay SSG sets');
        expect(markup).not.toContain('120 minutes');
    });

    it('names the release delay the edition uses', async () => {
        const markup = await renderToString(
            createSSRApp(LandingPage, {
                initial: parseSnapshot(snapshotFixture()),
                endpoint: '/board/standings.json',
                branding: ndduBranding(),
                now: Date.parse('2026-12-14T16:10:00+08:00'),
                releaseDelayMinutes: 45,
            }),
        );

        expect(markup).toContain(
            'only after a release delay of 45 minutes, which SSG sets',
        );
        expect(markup).toContain(
            'The delay is 45 minutes for now, set by SSG.',
        );
    });

    it('opens the page with the KISLAP 26 poster masthead', async () => {
        const markup = await render(snapshotFixture());

        expect(markup).toContain('pub-burst-prism');
        expect(markup).toContain('Vivomarista 2026');
        expect(markup).toContain(
            'Kindling the Marist spirit, radiating hope through a prism of unity',
        );
        expect(markup).toContain('datetime="2026-12-14"');
    });

    it('takes every organisation name, label and logo from the branding', async () => {
        const branding = ndduBranding();
        branding.panels.tabulator = {
            label: 'Audit Desk',
            name: 'Results Audit Desk',
            description: 'Checks every result.',
            logo_url: null,
        };
        branding.organisation.logo_url = null;
        const markup = await render(snapshotFixture(), branding);

        expect(markup).toContain('>Results Audit Desk<');
        expect(markup).toContain('Audit Desk alone verifies it');
        expect(markup).toContain('Only Audit Desk approves');
        expect(markup).toContain('Audit Desk panel');
        expect(markup).toContain('verified by Audit Desk count');
        expect(markup).not.toContain('COA');
        expect(markup).not.toContain('Results Audit Desk logo');
        expect(markup).not.toContain('Notre Dame of Dadiangas University logo');
        expect(markup.match(/width="160" height="160"/g)).toHaveLength(3);
    });

    it('names no deployment without branding', async () => {
        const markup = await render(null, DEFAULT_PAGE_BRANDING);

        expect(markup).toContain('>Standings<');
        expect(markup).not.toMatch(/NDDU|JPG|SSG|COA|TVP|Commission on Audit/);
        expect(markup).not.toContain('<img');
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

    it('sizes each standings bar by its share of the leader points', async () => {
        const markup = await render(snapshotFixture());

        expect(markup).toContain('pub-lane-bar');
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
        expect(markup.match(/<h2[ >]/g)).toHaveLength(5);
    });

    it('shows the race chart only when at least two days have releases', async () => {
        const raced = await render(snapshotFixture());
        const single = await render(
            snapshotFixture({ history: snapshotFixture().history.slice(0, 1) }),
        );

        expect(raced).toContain('id="race"');
        expect(raced).toContain('href="#race"');
        expect(raced).toContain('Red Lions lead after 3 days of releases.');
        expect(raced).toContain('The lead has changed hands once.');
        expect(single).not.toContain('id="race"');
        expect(single).not.toContain('href="#race"');
    });
});

describe('LandingPage category filter', () => {
    it('shows the general view only, even for an older document that lists categories', async () => {
        const legacy = {
            ...snapshotFixture(),
            categories: [{ name: 'Sports', color: 'green', rows: [] }],
        };
        const markup = await render(legacy);

        expect(markup).not.toContain('Rank the teams by category');
        expect(markup).not.toContain('All categories');
        expect(parseSnapshot(legacy)).not.toHaveProperty('categories');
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

describe('LandingPage in TV mode', () => {
    async function renderTv(tv: boolean): Promise<string> {
        return renderToString(
            createSSRApp(LandingPage, {
                initial: parseSnapshot(snapshotFixture()),
                endpoint: '/board/standings.json',
                branding: ndduBranding(),
                now: Date.parse('2026-12-14T16:10:00+08:00'),
                tv,
                slides: parseSlides([
                    {
                        kind: 'partners',
                        image_url: null,
                        image_alt: null,
                        duration_ms: 10000,
                    },
                ]),
            }),
        );
    }

    it('opens on the standings slide with the clock, the progress bar and the controls', async () => {
        const markup = await renderTv(true);

        expect(markup).toContain('id="standings"');
        expect(markup).toContain('data-clock');
        expect(markup).toContain('pub-tv-progress');
        expect(markup).toContain('animation-duration:25000ms');
        expect(markup).toContain('aria-label="Slideshow controls"');
        expect(markup).toContain('Slide 1 of 1');
        expect(markup).not.toContain('id="faq"');
        expect(markup).not.toContain('An official partnership of');
    });

    it('renders the normal page without any slideshow part', async () => {
        const markup = await renderTv(false);

        expect(markup).toContain('id="faq"');
        expect(markup).not.toContain('pub-tv-progress');
        expect(markup).not.toContain('Slideshow controls');
        expect(markup).not.toContain('Exit TV mode');
    });
});

describe('FaqSection', () => {
    it('renders each question as a native disclosure with its answer', async () => {
        const markup = await renderToString(
            createSSRApp(FaqSection, { branding: ndduBranding() }),
        );

        expect(markup.match(/<details/g)).toHaveLength(5);
        expect(markup.match(/<summary/g)).toHaveLength(5);
        expect(markup).not.toContain('<details open');
        expect(markup).toContain('Why is a result not here yet?');
        expect(markup).toContain(
            'A result appears only after COA verifies it and the release delay has passed.',
        );
    });
});

describe('parsePageBranding', () => {
    it('reads the branding prop the server sends', () => {
        expect(parsePageBranding(ndduBranding())).toEqual(ndduBranding());
    });

    it('falls back to the generic defaults for a malformed prop', () => {
        expect(
            parsePageBranding({ ...ndduBranding(), panels: { admin: null } }),
        ).toEqual(DEFAULT_PAGE_BRANDING);
        expect(parsePageBranding(undefined)).toEqual(DEFAULT_PAGE_BRANDING);
        expect(parsePageBranding('nope')).toEqual(DEFAULT_PAGE_BRANDING);
    });
});
