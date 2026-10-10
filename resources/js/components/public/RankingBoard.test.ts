import { createSSRApp, type Component } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { describe, expect, it } from 'vitest';
import { ranks, result, row, snapshotFixture } from './fixtures';
import RankingBoard from './RankingBoard.vue';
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

async function board(
    initial: Snapshot | null,
    now: number = AFTER_UPDATE,
): Promise<string> {
    return render(RankingBoard, {
        initial,
        endpoint: '/board/standings.json',
        now,
    });
}

function codesInOrder(markup: string): string[] {
    return [...markup.matchAll(/data-code="([A-Z]+)"/g)].map(
        (match) => match[1],
    );
}

describe('RankingBoard', () => {
    it('explains that standings will appear before the first release', async () => {
        const markup = await board(null);

        expect(markup).toContain(
            'Standings will appear after the first verified result is released',
        );
        expect(markup).toContain('NDDU Intramurals');
        expect(markup).not.toContain('data-code=');
        expect(markup).not.toContain('Last updated');
        expect(markup).not.toContain('Recent results');
    });

    it('shows the five department cards ordered by rank', async () => {
        const markup = await board(snapshotFixture());

        expect(codesInOrder(markup)).toEqual([
            'BC',
            'CEAT',
            'CEAS',
            'SHS',
            'CHS',
        ]);
        expect(markup).toContain('Red Lions');
        expect(markup).toContain('Orange Foxes');
        expect(markup).toContain('Business College');
    });

    it('shows rank, points with one decimal, medals and events counted on a card', async () => {
        const markup = await board(snapshotFixture());
        const card = markup.slice(
            markup.indexOf('data-code="BC"'),
            markup.indexOf('data-code="CEAT"'),
        );

        expect(card).toContain('<span class="sr-only">Rank </span>1');
        expect(card).toContain('27.0');
        expect(card).toContain('Gold');
        expect(card).toContain('Silver');
        expect(card).toContain('Bronze');
        expect(card).toContain('3 events counted');
        expect(markup).toContain('26.3');
        expect(markup).toContain('6.5');
    });

    it('counts a single event in the singular', async () => {
        const markup = await board(
            snapshotFixture({ standings: [row('BC', 1, 10)] }),
        );

        expect(markup).toContain('1 event counted');
    });

    it('marks tied departments with a Tied tag and lists the explanation', async () => {
        const markup = await board(
            snapshotFixture({
                standings: [
                    row('BC', 1, 18, { tied: true }),
                    row('CEAT', 1, 18, { tied: true }),
                    row('CEAS', 3, 12),
                ],
                notes: [
                    'BC and CEAT are tied on points and every tie-break rule. COA will decide.',
                ],
            }),
        );

        expect(markup.match(/pub-tag-tied/g)).toHaveLength(2);
        expect(markup).toContain('>Tied<');
        expect(markup).toContain(
            'BC and CEAT are tied on points and every tie-break rule. COA will decide.',
        );
    });

    it('shows no Tied tag when nothing is tied', async () => {
        const markup = await board(snapshotFixture());

        expect(markup).not.toContain('pub-tag-tied');
    });

    it('shows the last updated time in Manila time', async () => {
        const markup = await board(snapshotFixture());

        expect(markup).toContain('Last updated');
        expect(markup).toContain(
            '<time datetime="2026-12-14T16:05:00+08:00">16:05</time>',
        );
        expect(markup).toContain('Manila time');
    });

    it('shows the date as well when the update is not from today', async () => {
        const markup = await board(
            snapshotFixture(),
            Date.parse('2026-12-15T09:00:00+08:00'),
        );

        expect(markup).toContain('>Dec 14, 16:05</time>');
    });

    it('lists the recent results with ranks, the corrected tag, its time and the previous ranks', async () => {
        const markup = await board(
            snapshotFixture(),
            Date.parse('2026-12-14T16:10:00+08:00'),
        );

        expect(markup).toContain('Recent results');
        expect(markup).toContain('Basketball');
        expect(markup).toContain('Chess');
        expect(markup).toContain('Academics');
        expect(markup).toContain('pub-tag-corrected');
        expect(markup).toContain('Corrected');
        expect(markup).toContain('>15:20</time>');
        expect(markup).toContain('Previous ranks:');
        expect(markup).toContain('1 BC, 2 CEAT, 3 CEAS, 4 SHS, 5 CHS');
    });

    it('keeps the corrected tag but drops the previous ranks after a day', async () => {
        const markup = await board(
            snapshotFixture(),
            Date.parse('2026-12-15T15:21:00+08:00'),
        );

        expect(markup).toContain('pub-tag-corrected');
        expect(markup).not.toContain('Previous ranks:');
    });

    it('shows no corrected tag for an uncorrected result', async () => {
        const markup = await board(
            snapshotFixture({
                recent: [result('Basketball', '2026-12-14T16:05:00+08:00')],
            }),
        );

        expect(markup).not.toContain('pub-tag-corrected');
    });

    it('says so when no result has been released yet', async () => {
        const markup = await board(
            snapshotFixture({ standings: [], recent: [] }),
        );

        expect(markup).toContain('No result has been released yet.');
        expect(markup).toContain('No department has points yet.');
    });

    it('shows the Final badge for a closed edition and not for an open one', async () => {
        const final = await board(snapshotFixture({ final: true }));
        const open = await board(snapshotFixture({ final: false }));

        expect(final).toMatch(/pub-tag-final[^>]*>\s*Final\s*</);
        expect(open).not.toContain('pub-tag-final');
    });

    it('uses landmarks, headings and a polite live region', async () => {
        const markup = await board(snapshotFixture());

        expect(markup).toContain('<header');
        expect(markup).toContain('<main id="content"');
        expect(markup).toContain('<footer');
        expect(markup).toContain('<h1');
        expect(markup).toContain('id="standings-heading"');
        expect(markup).toContain('aria-labelledby="standings-heading"');
        expect(markup).toContain('id="recent-heading"');
        expect(markup).toContain('role="status"');
        expect(markup).toContain('aria-live="polite"');
        expect(markup).toContain('href="#content"');
        expect(markup).toContain('Skip to the standings');
    });

    it('draws team colors on chips and stripes and puts the text in the page color', async () => {
        const markup = await board(snapshotFixture());

        expect(markup).toContain(
            'background-color:#FFD400;color:#000000;border-color:#8A6D00',
        );
        expect(markup).toContain(
            'background-color:#FFFFFF;color:#000000;border-color:#6B7280',
        );
        expect(markup).toContain('background-color:#C8102E;color:#FFFFFF');
        expect(markup).not.toMatch(/<p[^>]*style="[^"]*color:#FFD400/);
        expect(markup).not.toMatch(/<h[1-6][^>]*style=/);
    });

    it('repairs an unreadable text color', async () => {
        const fixture = snapshotFixture({
            standings: [
                row('SHS', 1, 10, {
                    department: {
                        code: 'SHS',
                        name: 'Senior High School',
                        team_name: 'Yellow Tamaraws',
                        colors: {
                            fill: '#FFD400',
                            text: '#FFFFFF',
                            outline: null,
                        },
                    },
                }),
            ],
            recent: [],
        });

        const markup = await board(fixture);

        expect(markup).toContain('background-color:#FFD400;color:#000000');
        expect(markup).not.toContain('color:#FFFFFF');
    });

    it('never writes a color it cannot trust into a style', async () => {
        const fixture = snapshotFixture({
            standings: [
                row('BC', 1, 10, {
                    department: {
                        code: 'BC',
                        name: 'Business College',
                        team_name: 'Red Lions',
                        colors: {
                            fill: 'red; background-image: url(//evil.test/x)',
                            text: 'expression(alert(1))',
                            outline: 'url(javascript:alert(1))',
                        },
                    },
                }),
            ],
            recent: [],
        });

        const markup = await board(fixture);

        expect(markup).not.toContain('evil.test');
        expect(markup).not.toContain('expression(');
        expect(markup).not.toContain('javascript:');
    });

    it('encodes text that came from the data', async () => {
        const fixture = snapshotFixture({
            standings: [
                row('BC', 1, 10, {
                    department: {
                        code: 'BC',
                        name: '<script>alert(1)</script>',
                        team_name: '<img src=x onerror=alert(1)>',
                        colors: {
                            fill: '#C8102E',
                            text: '#FFFFFF',
                            outline: null,
                        },
                    },
                }),
            ],
            recent: [
                result('<b>Chess</b>', '2026-12-14T16:05:00+08:00', {
                    ranks: ranks('BC'),
                }),
            ],
            notes: ['<i>note</i>'],
        });

        const markup = await board(fixture);

        expect(markup).not.toContain('<script>');
        expect(markup).not.toContain('<img src=x');
        expect(markup).not.toContain('<b>Chess</b>');
        expect(markup).not.toContain('<i>note</i>');
        expect(markup).toContain('&lt;script&gt;');
        expect(markup).toContain('&lt;img src=x onerror=alert(1)&gt;');
    });

    it('states that the page holds no cookies and no personal data', async () => {
        const markup = await board(null);

        expect(markup).toContain(
            'sets no cookies and collects no personal data',
        );
    });

    it('offers the theme switch with a target of at least 44 pixels', async () => {
        const markup = await board(snapshotFixture());

        expect(markup).toContain('min-h-11');
        expect(markup).toContain('min-w-11');
        expect(markup).toContain('Dark theme');
    });
});

describe('StatusBanners', () => {
    const base = {
        online: true,
        status: 'live',
        updatedAt: '15:20',
        hasSnapshot: true,
    };

    it('shows nothing while all is well', async () => {
        const markup = await render(StatusBanners, base);

        expect(markup).not.toContain('offline');
        expect(markup).not.toContain('Could not');
        expect(markup).toContain('aria-live="polite"');
    });

    it('shows the offline banner with the time of the last update', async () => {
        const markup = await render(StatusBanners, {
            ...base,
            online: false,
            status: 'offline',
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

    it('shows a small error line that keeps the last data', async () => {
        const markup = await render(StatusBanners, {
            ...base,
            status: 'error',
        });

        expect(markup).toContain(
            'Could not refresh the standings. Showing the last update at 15:20. Trying again shortly.',
        );
        expect(markup).not.toContain('You are offline');
    });

    it('shows the load error when there is no data at all', async () => {
        const markup = await render(StatusBanners, {
            online: true,
            status: 'error',
            updatedAt: '',
            hasSnapshot: false,
        });

        expect(markup).toContain(
            'Could not load the standings. Trying again shortly.',
        );
    });

    it('prefers the offline banner to the error line', async () => {
        const markup = await render(StatusBanners, {
            ...base,
            online: false,
            status: 'error',
        });

        expect(markup).toContain('You are offline.');
        expect(markup).not.toContain('Could not refresh');
    });
});

describe('ThemeToggle', () => {
    it('offers the other theme', async () => {
        const light = await render(ThemeToggle, { isDark: false });
        const dark = await render(ThemeToggle, { isDark: true });

        expect(light).toContain('type="button"');
        expect(light).toContain('Dark theme');
        expect(dark).toContain('Light theme');
        expect(light).toContain('aria-hidden="true"');
    });
});

describe('TeamChip', () => {
    it('shows the code as text so color is never the only signal', async () => {
        const markup = await render(TeamChip, {
            code: 'CHS',
            colors: { fill: '#FFFFFF', text: '#000000', outline: '#6B7280' },
        });

        expect(markup).toContain('>CHS<');
        expect(markup).toContain('border-color:#6B7280');
    });

    it('renders the code without colors', async () => {
        const markup = await render(TeamChip, { code: 'XYZ', colors: null });

        expect(markup).toContain('>XYZ<');
        expect(markup).not.toMatch(/style="[^"]+"/);
    });
});
