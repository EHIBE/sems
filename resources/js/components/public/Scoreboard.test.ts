import { createSSRApp, type Component } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { describe, expect, it } from 'vitest';
import LandingPage from '@/components/landing/LandingPage.vue';
import { awardWinner, ranks, result, row, snapshotFixture } from './fixtures';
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
    return [...markup.matchAll(/<li[^>]*data-code="([A-Z]+)"/g)].map(
        (match) => match[1],
    );
}

describe('first view', () => {
    it('puts the lanes before any other section and has no hero', async () => {
        const markup = await page(snapshotFixture());

        expect(markup.indexOf('class="pub-lanes"')).toBeGreaterThan(-1);
        expect(markup.indexOf('class="pub-lanes"')).toBeLessThan(
            markup.indexOf('id="results"'),
        );
        expect(markup).not.toContain('See the standings');
        expect(markup).toContain('<h1');
    });

    it('lists the teams in rank order in a labelled ordered list', async () => {
        const markup = await page(snapshotFixture());

        expect(codesInOrder(markup)).toEqual([
            'BC',
            'CEAT',
            'CEAS',
            'SHS',
            'CHS',
        ]);
        expect(markup).toMatch(
            /<ol class="pub-lanes"[^>]*aria-label="Team standings, ranked by points"/,
        );
        expect(
            markup.match(/<span class="sr-only">Rank <\/span>/g)?.length,
        ).toBeGreaterThanOrEqual(5);
        expect(markup).toContain('<span class="sr-only">BC, </span>');
    });

    it('keeps the Final badge out of the heading', async () => {
        const markup = await page(snapshotFixture({ final: true }));

        expect(markup).toMatch(/<\/h1><span class="pub-tag pub-tag-final"/);
        expect(markup).not.toMatch(/<h1[^>]*>[^<]*<span/);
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

describe('percentage-based first view', () => {
    it('names the method and words the race in percentage points', async () => {
        const markup = await page(
            snapshotFixture({
                scoring_method: 'percentage',
                standings: [
                    row('CEAS', 1, 328, { score_percent: 50 }),
                    row('BC', 2, 554, { score_percent: 43.75 }),
                ],
            }),
        );

        expect(markup).toContain('data-method');
        expect(markup).toContain('Percentage-based standings.');
        expect(markup).toContain(
            'Black Manta Rays lead Red Lions by 6.25 percentage points.',
        );
    });

    it('says nothing about a method for accumulated points', async () => {
        const markup = await page(snapshotFixture());

        expect(markup).not.toContain('data-method');
    });
});

describe('Leaderboard', () => {
    const rows = snapshotFixture().standings;

    it('marks only the leader with the gold lane', async () => {
        const markup = await render(Leaderboard, { rows, movement: {} });

        expect(markup.match(/pub-leader/g)).toHaveLength(1);
        expect(markup).toMatch(/pub-leader[^>]*data-code="BC"/);
    });

    it('states a tie with the teams involved and keeps both gold', async () => {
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

    it('gives each lane its gap to the leader and the leader says it leads', async () => {
        const markup = await render(Leaderboard, { rows, movement: {} });

        expect(markup).toContain('>Leads<');
        expect(markup).toContain('>0.7 behind<');
        expect(markup).toContain('>8.0 behind<');
        expect(markup).toContain('>20.5 behind<');
    });

    it('gives tied leaders no gap and keeps the others measured from them', async () => {
        const markup = await render(Leaderboard, {
            rows: [
                row('BC', 1, 20, { tied: true }),
                row('CEAT', 1, 20, { tied: true }),
                row('CEAS', 3, 10),
            ],
            movement: {},
        });

        expect(markup.match(/>Leads</g)).toHaveLength(2);
        expect(markup).toContain('>10.0 behind<');
    });

    it('runs the lanes on the overall score of a percentage-based edition', async () => {
        const markup = await render(Leaderboard, {
            rows: [
                row('CEAS', 1, 328, { score_percent: 50 }),
                row('BC', 2, 554, { score_percent: 43.75 }),
                row('CEAT', 3, 500, { score_percent: 0 }),
            ],
            movement: {},
            method: 'percentage',
        });

        expect(codesInOrder(markup)).toEqual(['CEAS', 'BC', 'CEAT']);
        expect(markup).toContain('ranked by overall score');
        expect(markup).toContain('>50.00<');
        expect(markup).toContain('>43.75<');
        expect(markup).toContain('>6.25 % behind<');
        expect(markup).toContain('>50.00 % behind<');
        expect(markup).toContain('554.0 points.');
        expect(markup).not.toContain('>pts<');
        expect(markup).toMatch(/data-code="BC"[^>]*--p:\s*0\.8750/);
    });

    it('does not crown anyone when everyone shares rank one', async () => {
        const flat = [
            row('BC', 1, 0, { tied: true }),
            row('CEAT', 1, 0, { tied: true }),
        ];
        const markup = await render(Leaderboard, { rows: flat, movement: {} });

        expect(markup).not.toContain('pub-leader');
        expect(markup.match(/>Level on points</g)).toHaveLength(2);
    });

    it('renders a single team without a leader highlight', async () => {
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
            team: {
                code: 'CEAT',
                name: 'College of Engineering, Architecture, and Technology Extension Campus Division',
                squad_name: 'Orange Foxes of the Southern Highlands',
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

    it('says how far a team moved with words and not only an arrow', async () => {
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
            team: {
                code: 'BC',
                name: '<script>alert(1)</script>',
                squad_name: '<img src=x onerror=alert(1)>',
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
        expect(markup).not.toContain('data-code=');
        expect(markup).not.toContain('Latest results');
        expect(markup).toContain('Who runs the results');
    });

    it('draws a skeleton that is hidden from screen readers', async () => {
        const markup = await render(LeaderboardSkeleton, {});

        expect(markup).toContain('aria-hidden="true"');
        expect(markup).toContain('pub-skeleton');
        expect(markup).not.toContain('data-code=');
        expect(markup).not.toContain('No standings yet');
    });

    it('shows the empty state alone before the page has loaded', async () => {
        const markup = await page(null);

        expect(markup).toContain('No standings yet');
        expect(markup).not.toContain('data-skeleton');
        expect(markup).not.toContain('Could not load');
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

        expect(markup).toContain('No team has points yet.');
        expect(markup).toContain('No result has been released yet.');
        expect(markup).not.toContain('By event');
    });
});

describe('results', () => {
    const teams = Object.fromEntries(
        snapshotFixture().standings.flatMap((entry) =>
            entry.team === null ? [] : [[entry.team.code, entry.team]],
        ),
    );

    it('lists recent results on a timeline with the corrected tag and previous ranks', async () => {
        const markup = await render(RecentResults, {
            results: snapshotFixture().recent,
            teams,
            nowMs: AFTER_UPDATE,
        });

        expect(markup).toContain('Basketball');
        expect(markup).toContain('Chess');
        expect(markup).toContain('pub-tag-corrected');
        expect(markup).toContain(
            'Previous ranks: 1 BC, 2 CEAT, 3 CEAS, 4 SHS, 5 CHS',
        );
    });

    it('lists the awardees with the winner, the squad and the points, escaped', async () => {
        const markup = await render(RecentResults, {
            results: [],
            awards: [
                awardWinner({ name: '<img src=x onerror=alert(1)>' }),
                awardWinner({
                    award: 'Best Speaker',
                    code: null,
                    points: 0,
                    name: 'Maria Santos',
                }),
                awardWinner({ award: 'Best Float', name: null }),
            ],
            teams,
            nowMs: AFTER_UPDATE,
        });

        expect(markup).toContain('Awards');
        expect(markup).toContain('Best Debater');
        expect(markup).toContain('+75.0 points');
        expect(markup).toContain('&lt;img src=x onerror=alert(1)&gt;');
        expect(markup).not.toContain('<img src=x');
        expect(markup).toContain('Maria Santos');
        expect(markup).toContain('pub-place-team">Yellow Tamaraws</span>');
        expect(markup.match(/points</g)?.length ?? 0).toBe(2);
    });

    it('shows no awards group without awardees', async () => {
        const markup = await render(RecentResults, {
            results: snapshotFixture().recent,
            teams,
            nowMs: AFTER_UPDATE,
        });

        expect(markup).not.toContain('Awards');
    });

    it('drops the previous ranks after a day', async () => {
        const markup = await render(RecentResults, {
            results: snapshotFixture().recent,
            teams,
            nowMs: Date.parse('2026-12-16T09:00:00+08:00'),
        });

        expect(markup).toContain('pub-tag-corrected');
        expect(markup).not.toContain('Previous ranks');
    });

    it('shows every place of each event with the squad name next to the code', async () => {
        const markup = await render(RecentResults, {
            results: snapshotFixture().recent,
            teams,
            nowMs: AFTER_UPDATE,
        });

        expect(markup).toContain('Sports. Released');
        expect(markup).toContain('Academics. Released');
        expect(markup.match(/class="pub-place"/g)).toHaveLength(10);
        expect(markup).toMatch(
            />BC<\/span><\/span><span class="pub-place-team">Red Lions</,
        );
        expect(markup).toContain('White Wolves');
        expect(markup).not.toContain('<select');
    });

    it('shows the latest six results and offers the earlier ones', async () => {
        const many = Array.from({ length: 8 }, (_, index) =>
            result(`Event ${index + 1}`, '2026-12-14T16:05:00+08:00'),
        );
        const markup = await render(RecentResults, {
            results: many,
            teams,
            nowMs: AFTER_UPDATE,
        });

        expect(markup.match(/class="pub-result"/g)).toHaveLength(6);
        expect(markup).toContain('Show 2 earlier results');
        expect(markup).toContain('aria-expanded="false"');
        expect(markup).not.toContain('Event 7');
    });

    it('falls back to the code when a result names an unknown team', async () => {
        const markup = await render(RecentResults, {
            results: [
                result('Chess', '2026-12-14T16:05:00+08:00', {
                    ranks: ranks('XYZ'),
                }),
            ],
            teams,
            nowMs: AFTER_UPDATE,
        });

        expect(markup).toContain('<span class="pub-place-team">XYZ</span>');
    });

    it('encodes event names that came from the data', async () => {
        const markup = await render(RecentResults, {
            results: [
                result('<b>Chess</b>', '2026-12-14T16:05:00+08:00', {
                    ranks: ranks('BC'),
                }),
            ],
            teams,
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

    it('shows all five lanes and nothing below them, without repeating the title', async () => {
        const markup = await page(snapshotFixture(), { tv: true });

        expect(codesInOrder(markup)).toEqual([
            'BC',
            'CEAT',
            'CEAS',
            'SHS',
            'CHS',
        ]);
        expect(markup).not.toContain('id="results"');
        expect(markup).not.toContain('id="organisations"');
        expect(markup).not.toContain('class="pub-nav"');
        expect(markup).not.toContain('Menu');
        expect(markup.match(/NDDU Intramurals 2026/g)).toHaveLength(1);
        expect(markup).toContain('>Exit TV mode<');
    });

    it('offers the switch in the normal header', async () => {
        const markup = await page(snapshotFixture());

        expect(markup).toContain('TV mode');
        expect(markup).not.toContain('pub-tv"');
    });
});

describe('chrome', () => {
    it('draws team colors only as the stripe of a white bib plate', async () => {
        const markup = await page(snapshotFixture());

        expect(markup).toContain(
            'class="pub-bib-stripe" style="background-color:#FFD400;border-color:#8A6D00;"',
        );
        expect(markup).toContain(
            'class="pub-bib-stripe" style="background-color:#C8102E;"',
        );
        expect(markup).not.toMatch(/class="pub-bib" style=/);
        expect(markup).not.toMatch(/style="[^"]*(?:^|;)color:/);
        expect(markup).not.toMatch(/<h[1-6][^>]*style=/);
    });

    it('keeps the code in plate ink and never writes an untrusted color', async () => {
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

        expect(unreadable).toContain('style="background-color:#FFD400;"');
        expect(unreadable).not.toContain('#FFFFFF');
        expect(hostile).not.toMatch(/style="[^"]+"/);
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

describe('race track', () => {
    it('draws a points scale with round ticks up to the leader and hides it from screen readers', async () => {
        const markup = await render(Leaderboard, {
            rows: snapshotFixture().standings,
            movement: {},
        });

        expect(markup).toMatch(/class="pub-scale" aria-hidden="true"/);
        expect(markup).toContain('>0<');
        expect(markup).toContain('>10<');
        expect(markup).toContain('>20<');
        expect(markup).not.toContain('>13.5<');
        expect(markup).toContain('pub-lane-bar');
    });

    it('draws no scale when nobody has points', async () => {
        const markup = await render(Leaderboard, {
            rows: [row('BC', 1, 0), row('CEAT', 1, 0)],
            movement: {},
        });

        expect(markup).not.toContain('pub-scale');
    });

    it('states the race in a sentence and shows that the page is live', async () => {
        const markup = await page(snapshotFixture());

        expect(markup).toContain('Red Lions lead Orange Foxes by 0.7 points.');
        expect(markup).toMatch(/class="pub-live" data-state="live"/);
        expect(markup).toContain('Live');
    });

    it('stands the first three places of a result on a podium and lists the rest', async () => {
        const markup = await render(RecentResults, {
            results: [result('Basketball', '2026-12-14T15:00:00+08:00')],
            teams: Object.fromEntries(
                snapshotFixture().standings.flatMap((entry) =>
                    entry.team === null ? [] : [[entry.team.code, entry.team]],
                ),
            ),
            nowMs: AFTER_UPDATE,
        });

        expect(markup.match(/data-podium="\d"/g)).toEqual([
            'data-podium="1"',
            'data-podium="2"',
            'data-podium="3"',
        ]);
        expect(markup.match(/class="pub-place"/g)).toHaveLength(5);
    });

    it('marks a result released in the last half hour as just released', async () => {
        const teams = {};
        const fresh = await render(RecentResults, {
            results: [result('Chess', '2026-12-14T16:50:00+08:00')],
            teams,
            nowMs: AFTER_UPDATE,
        });
        const older = await render(RecentResults, {
            results: [result('Chess', '2026-12-14T15:00:00+08:00')],
            teams,
            nowMs: AFTER_UPDATE,
        });

        expect(fresh).toContain('Just released');
        expect(fresh).toContain('data-fresh');
        expect(older).not.toContain('Just released');
    });
});
