import { createSSRApp, type Component } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { describe, expect, it } from 'vitest';
import LandingPage from '@/components/landing/LandingPage.vue';
import { ranks, result, row, snapshotFixture } from './fixtures';
import EventResults from './EventResults.vue';
import Leaderboard from './Leaderboard.vue';
import LeaderboardSkeleton from './LeaderboardSkeleton.vue';
import RecentResults from './RecentResults.vue';
import StatusBanners from './StatusBanners.vue';
import TeamChip from './TeamChip.vue';
import ThemeToggle from './ThemeToggle.vue';
import type { Snapshot } from './types';

const AFTER_UPDATE = Date.parse('2026-12-14T17:00:00+08:00');

async function render(
    component: Component,
    props: Record<string, unknown>,
): Promise<string> {
    return renderToString(createSSRApp(component, props));
}

async function page(
    initial: Snapshot | null,
    extra: Record<string, unknown> = {},
): Promise<string> {
    return render(LandingPage, {
        initial,
        endpoint: '/board/standings.json',
        now: AFTER_UPDATE,
        ...extra,
    });
}

function codesInOrder(markup: string): string[] {
    return [...markup.matchAll(/<tr[^>]*data-code="([A-Z]+)"/g)].map(
        (match) => match[1],
    );
}

describe('first view', () => {
    it('puts the leaderboard before any section and has no hero', async () => {
        const markup = await page(snapshotFixture());

        expect(markup.indexOf('<table')).toBeGreaterThan(-1);
        expect(markup.indexOf('<table')).toBeLessThan(
            markup.indexOf('id="how-it-works"'),
        );
        expect(markup).not.toContain('See the standings');
        expect(markup).toContain('<h1');
    });

    it('lists the departments in rank order in a real table with headers', async () => {
        const markup = await page(snapshotFixture());

        expect(codesInOrder(markup)).toEqual([
            'BC',
            'CEAT',
            'CEAS',
            'SHS',
            'CHS',
        ]);
        expect(markup).toContain('<caption');
        expect(markup).toContain('scope="col"');
        expect(markup).toContain('scope="row"');
    });

    it('shows rank, points with one decimal, medals and events counted', async () => {
        const markup = await page(snapshotFixture());

        expect(markup).toContain('27.0');
        expect(markup).toContain('26.3');
        expect(markup).toContain('3 events counted');
        expect(markup).toContain('Gold 2, silver 1, bronze 0');
        expect(markup).toContain('Red Lions');
        expect(markup).toContain('Business College');
    });

    it('shows the updated time in Manila time with a polite live region', async () => {
        const markup = await page(snapshotFixture());

        expect(markup).toContain('aria-live="polite"');
        expect(markup).toContain('Updated');
        expect(markup).toContain('16:05');
        expect(markup).toContain('Manila time');
    });

    it('shows the date when the update is not from today', async () => {
        const markup = await page(snapshotFixture(), {
            now: Date.parse('2026-12-16T09:00:00+08:00'),
        });

        expect(markup).toContain('Dec 14, 16:05');
    });

    it('keeps the skip link and the landmarks', async () => {
        const markup = await page(snapshotFixture());

        expect(markup).toContain('href="#content"');
        expect(markup).toContain('Skip to the standings');
        expect(markup).toContain('<main');
        expect(markup).toContain('<footer');
        expect(markup).toContain('aria-label="Main"');
    });
});

describe('Leaderboard', () => {
    const rows = snapshotFixture().standings;

    it('marks only the leader with the gold lane', async () => {
        const markup = await render(Leaderboard, { rows, movement: {} });

        expect(markup.match(/pub-leader/g)).toHaveLength(1);
        expect(markup).toMatch(/pub-leader[^>]*data-code="BC"/);
    });

    it('states a tie with the departments involved and keeps both gold', async () => {
        const tied = [
            row('BC', 1, 20, { tied: true }),
            row('CEAT', 1, 20, { tied: true }),
            row('CEAS', 3, 10),
        ];
        const markup = await render(Leaderboard, {
            rows: tied,
            movement: {},
        });

        expect(markup).toContain('Tied for 1st with CEAT');
        expect(markup).toContain('Tied for 1st with BC');
        expect(markup.match(/pub-leader/g)).toHaveLength(2);
    });

    it('does not crown anyone when everyone shares rank one', async () => {
        const flat = [
            row('BC', 1, 0, { tied: true }),
            row('CEAT', 1, 0, { tied: true }),
        ];
        const markup = await render(Leaderboard, { rows: flat, movement: {} });

        expect(markup).not.toContain('pub-leader');
    });

    it('renders a single department without a leader highlight', async () => {
        const markup = await render(Leaderboard, {
            rows: [row('BC', 1, 5)],
            movement: {},
        });

        expect(markup).toContain('data-code="BC"');
        expect(markup).not.toContain('pub-leader');
    });

    it('counts one event in the singular', async () => {
        const markup = await render(Leaderboard, {
            rows: [row('BC', 1, 5, { events_counted: 1 })],
            movement: {},
        });

        expect(markup).toContain('1 event counted');
    });

    it('keeps long names and very large numbers whole', async () => {
        const long = row('CEAT', 1, 123456.5, {
            department: {
                code: 'CEAT',
                name: 'College of Engineering, Architecture, and Technology Extension Campus Division',
                team_name: 'Orange Foxes of the Southern Highlands',
                colors: { fill: '#F26B0F', text: '#000000', outline: null },
            },
        });
        const markup = await render(Leaderboard, {
            rows: [long, row('BC', 2, 99999.9)],
            movement: {},
        });

        expect(markup).toContain('123456.5');
        expect(markup).toContain('Extension Campus Division');
        expect(markup).toContain('Orange Foxes of the Southern Highlands');
    });

    it('says how far a department moved with words and not only an arrow', async () => {
        const markup = await render(Leaderboard, {
            rows,
            movement: { BC: 1, CEAT: -1 },
        });

        expect(markup).toContain('Up 1 place');
        expect(markup).toContain('Down 1 place');
    });

    it('shows no movement when there is none', async () => {
        const markup = await render(Leaderboard, { rows, movement: {} });

        expect(markup).not.toContain('Up ');
        expect(markup).not.toContain('Down ');
    });

    it('encodes text that came from the data', async () => {
        const hostile = row('BC', 1, 10, {
            department: {
                code: 'BC',
                name: '<script>alert(1)</script>',
                team_name: '<img src=x onerror=alert(1)>',
                colors: { fill: '#C8102E', text: '#FFFFFF', outline: null },
            },
        });
        const markup = await render(Leaderboard, {
            rows: [hostile],
            movement: {},
        });

        expect(markup).not.toContain('<script>');
        expect(markup).not.toContain('<img src=x');
        expect(markup).toContain('&lt;script&gt;');
    });
});

describe('states', () => {
    it('explains that standings will appear before the first release', async () => {
        const markup = await page(null);

        expect(markup).toContain('No standings yet');
        expect(markup).toContain(
            'Standings will appear after the first verified result is released',
        );
        expect(markup).not.toContain('<table');
        expect(markup).not.toContain('Recent results');
        expect(markup).toContain('How results are verified and released');
    });

    it('draws a skeleton that is hidden from screen readers', async () => {
        const markup = await render(LeaderboardSkeleton, {});

        expect(markup).toContain('aria-hidden="true"');
        expect(markup).toContain('pub-skeleton');
        expect(markup).not.toContain('<table');
    });

    it('shows the offline banner with the time of the last update', async () => {
        const markup = await render(StatusBanners, {
            online: false,
            status: 'offline',
            updatedAt: '15:20',
            hasSnapshot: true,
        });

        expect(markup).toContain('You are offline. Showing last update 15:20');
    });

    it('shows a plain offline banner when there is nothing to show', async () => {
        const markup = await render(StatusBanners, {
            online: false,
            status: 'offline',
            updatedAt: '',
            hasSnapshot: false,
        });

        expect(markup).toContain('You are offline.');
        expect(markup).not.toContain('Showing last update');
    });

    it('shows the fetch error and keeps the last data when there is one', async () => {
        const kept = await render(StatusBanners, {
            online: true,
            status: 'error',
            updatedAt: '15:20',
            hasSnapshot: true,
        });
        const none = await render(StatusBanners, {
            online: true,
            status: 'error',
            updatedAt: '',
            hasSnapshot: false,
        });

        expect(kept).toContain(
            'Could not refresh the standings. Showing the last update at 15:20. Trying again shortly.',
        );
        expect(none).toContain(
            'Could not load the standings. Trying again shortly.',
        );
    });

    it('prefers the offline banner to the error line', async () => {
        const markup = await render(StatusBanners, {
            online: false,
            status: 'error',
            updatedAt: '15:20',
            hasSnapshot: true,
        });

        expect(markup).toContain('You are offline.');
        expect(markup).not.toContain('Could not refresh');
    });

    it('warns when the page has not refreshed for a while', async () => {
        const markup = await render(StatusBanners, {
            online: true,
            status: 'live',
            updatedAt: '15:20',
            hasSnapshot: true,
            staleMinutes: 4,
        });

        expect(markup).toContain('Not refreshed for 4 min');
    });

    it('stays quiet while all is well', async () => {
        const markup = await render(StatusBanners, {
            online: true,
            status: 'live',
            updatedAt: '15:20',
            hasSnapshot: true,
            staleMinutes: null,
        });

        expect(markup).not.toContain('Not refreshed');
        expect(markup).not.toContain('offline');
        expect(markup).toContain('aria-live="polite"');
    });

    it('shows the Final tag for a closed edition and not for an open one', async () => {
        const closed = await page(snapshotFixture({ final: true }));
        const open = await page(snapshotFixture());

        expect(closed).toContain('pub-tag-final');
        expect(open).not.toContain('pub-tag-final');
    });

    it('shows the note lines of the snapshot', async () => {
        const markup = await page(
            snapshotFixture({ notes: ['Rank 3 is under review'] }),
        );

        expect(markup).toContain('Rank 3 is under review');
    });

    it('says when no standing or result exists yet', async () => {
        const markup = await page(
            snapshotFixture({ standings: [], recent: [] }),
        );

        expect(markup).toContain('No department has points yet.');
        expect(markup).toContain('No result has been released yet.');
        expect(markup).not.toContain('By event');
    });
});

describe('results', () => {
    const departments = Object.fromEntries(
        snapshotFixture().standings.map((entry) => [
            entry.department.code,
            entry.department,
        ]),
    );

    it('lists recent results on a timeline with the corrected tag and previous ranks', async () => {
        const markup = await render(RecentResults, {
            results: snapshotFixture().recent,
            departments,
            nowMs: AFTER_UPDATE,
        });

        expect(markup).toContain('Basketball');
        expect(markup).toContain('Chess');
        expect(markup).toContain('pub-tag-corrected');
        expect(markup).toContain(
            'Previous ranks: 1 BC, 2 CEAT, 3 CEAS, 4 SHS, 5 CHS',
        );
    });

    it('drops the previous ranks after a day', async () => {
        const markup = await render(RecentResults, {
            results: snapshotFixture().recent,
            departments,
            nowMs: Date.parse('2026-12-16T09:00:00+08:00'),
        });

        expect(markup).toContain('pub-tag-corrected');
        expect(markup).not.toContain('Previous ranks');
    });

    it('offers the per event view from the released results', async () => {
        const markup = await render(EventResults, {
            results: snapshotFixture().recent,
            departments,
            nowMs: AFTER_UPDATE,
        });

        expect(markup).toContain('<select');
        expect(markup).toContain('Basketball (Sports)');
        expect(markup).toContain('Chess (Academics)');
        expect(markup).toContain('Red Lions');
    });

    it('encodes event names that came from the data', async () => {
        const markup = await render(RecentResults, {
            results: [
                result('<b>Chess</b>', '2026-12-14T16:05:00+08:00', {
                    ranks: ranks('BC'),
                }),
            ],
            departments,
            nowMs: AFTER_UPDATE,
        });

        expect(markup).not.toContain('<b>Chess</b>');
        expect(markup).toContain('&lt;b&gt;Chess&lt;/b&gt;');
    });
});

describe('TV mode', () => {
    it('drops the navigation and the footer and shows a clock and the stamp', async () => {
        const markup = await page(snapshotFixture(), { tv: true });

        expect(markup).toContain('pub-tv');
        expect(markup).toContain('data-clock');
        expect(markup).toContain('Exit TV mode');
        expect(markup).toContain('Updated');
        expect(markup).not.toContain('aria-label="Main"');
        expect(markup).not.toContain('<footer');
        expect(markup).not.toContain('id="faq"');
        expect(markup).toContain('data-code="BC"');
    });

    it('offers the switch in the normal header', async () => {
        const markup = await page(snapshotFixture());

        expect(markup).toContain('TV mode');
        expect(markup).not.toContain('pub-tv"');
    });
});

describe('chrome', () => {
    it('draws team colors on the bib and puts readable text on it', async () => {
        const markup = await page(snapshotFixture());

        expect(markup).toContain(
            'background-color:#FFD400;color:#000000;border-color:#8A6D00',
        );
        expect(markup).toContain('background-color:#C8102E;color:#FFFFFF');
        expect(markup).not.toMatch(/<h[1-6][^>]*style=/);
    });

    it('repairs an unreadable text color and never writes an untrusted one', async () => {
        const unreadable = await render(TeamChip, {
            code: 'SHS',
            colors: { fill: '#FFD400', text: '#FFFFFF', outline: null },
        });
        const hostile = await render(TeamChip, {
            code: 'BC',
            colors: {
                fill: 'red; background-image: url(//evil.test/x)',
                text: 'expression(alert(1))',
                outline: 'url(javascript:alert(1))',
            },
        });

        expect(unreadable).toContain('background-color:#FFD400;color:#000000');
        expect(hostile).not.toContain('evil.test');
        expect(hostile).not.toContain('javascript:');
    });

    it('renders the code as text so color is never the only signal', async () => {
        const markup = await render(TeamChip, { code: 'XYZ', colors: null });

        expect(markup).toContain('>XYZ<');
        expect(markup).not.toMatch(/style="[^"]+"/);
    });

    it('offers the other theme with an accessible name', async () => {
        const light = await render(ThemeToggle, { isDark: false });
        const dark = await render(ThemeToggle, { isDark: true });

        expect(light).toContain('Dark theme');
        expect(dark).toContain('Light theme');
        expect(light).toContain('aria-hidden="true"');
    });

    it('states that the page holds no cookies and no personal data', async () => {
        const markup = await page(null);

        expect(markup).toContain(
            'sets no cookies and collects no personal data',
        );
    });

    it('sets no inline html and no third party request', async () => {
        const markup = await page(snapshotFixture());

        expect(markup).not.toMatch(/(?:src|href)="https?:\/\//);
    });
});
