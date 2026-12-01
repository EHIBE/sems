import { createSSRApp, type Component } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { describe, expect, it } from 'vitest';
import LandingPage from '@/components/landing/LandingPage.vue';
import { snapshotFixture } from './fixtures';
import Leaderboard from './Leaderboard.vue';
import {
    isNewer,
    movementFor,
    parseSnapshot,
    raceSummary,
    revealCountdown,
} from './snapshot';
import type { Curtain, Snapshot, StandingRow } from './types';

const AFTER_UPDATE = Date.parse('2026-12-14T17:00:00+08:00');

const CURTAIN: Curtain = {
    mode: 'curtain',
    headline: 'Results at the closing programme',
    message: null,
    reveal_at: '2026-12-14T18:00:00+08:00',
};

async function render(
    component: Component,
    props: Record<string, unknown>,
): Promise<string> {
    return renderToString(createSSRApp(component, props));
}

async function page(initial: Snapshot): Promise<string> {
    return render(LandingPage, {
        initial,
        endpoint: '/board/standings.json',
        now: AFTER_UPDATE,
    });
}

function anonymousRows(): StandingRow[] {
    return snapshotFixture().standings.map((entry) => ({
        ...entry,
        team: null,
    }));
}

function document(extra: Record<string, unknown>): unknown {
    return JSON.parse(JSON.stringify({ ...snapshotFixture(), ...extra }));
}

describe('parseSnapshot with a curtain', () => {
    it('reads a shown document without a curtain', () => {
        expect(parseSnapshot(document({}))?.curtain).toBeNull();
    });

    it('reads a curtain document and keeps nothing of the standings, the race or the notes', () => {
        const parsed = parseSnapshot(document({ curtain: CURTAIN }));

        expect(parsed?.curtain).toEqual(CURTAIN);
        expect(parsed?.standings).toEqual([]);
        expect(parsed?.history).toEqual([]);
        expect(parsed?.notes).toEqual([]);
        expect(parsed?.recent).toHaveLength(2);
    });

    it('reads anonymous standings with a null team', () => {
        const parsed = parseSnapshot(
            document({
                standings: anonymousRows(),
                curtain: { ...CURTAIN, mode: 'anonymous', reveal_at: null },
            }),
        );

        expect(parsed?.standings).toHaveLength(5);
        expect(parsed?.standings.every((entry) => entry.team === null)).toBe(
            true,
        );
        expect(raceSummary(parsed?.standings ?? [])).toBe('');
        expect(parsed === null ? null : movementFor(parsed, parsed)).toEqual(
            {},
        );
    });

    it('refuses a null team without an anonymous curtain', () => {
        expect(parseSnapshot(document({ standings: anonymousRows() }))).toBe(
            null,
        );
    });

    it('refuses a team in anonymous standings', () => {
        expect(
            parseSnapshot(
                document({ curtain: { ...CURTAIN, mode: 'anonymous' } }),
            ),
        ).toBeNull();
    });

    it.each([
        ['an unknown mode', { ...CURTAIN, mode: 'blackout' }],
        ['a missing headline', { ...CURTAIN, headline: undefined }],
        ['a message that is not text', { ...CURTAIN, message: 5 }],
        ['a reveal time that is not a time', { ...CURTAIN, reveal_at: 'soon' }],
        ['a curtain that is not an object', 'hidden'],
    ])('refuses a curtain with %s', (_label, value) => {
        expect(parseSnapshot(document({ curtain: value }))).toBeNull();
    });

    it('keeps a follow link only when it is https to an allowed Facebook host', () => {
        const linkOf = (url: string): string | undefined =>
            parseSnapshot(
                document({ curtain: { ...CURTAIN, follow_url: url } }),
            )?.curtain?.follow_url;

        expect(linkOf('https://fb.me/tvp')).toBe('https://fb.me/tvp');
        expect(linkOf('javascript:alert(1)')).toBeUndefined();
        expect(linkOf('http://www.facebook.com/tvp')).toBeUndefined();
        expect(linkOf('https://facebook.com.evil.test/')).toBeUndefined();
        expect(linkOf('https://user@www.facebook.com/')).toBeUndefined();
        expect(parseSnapshot(document({ curtain: CURTAIN }))?.curtain).toEqual(
            CURTAIN,
        );
    });

    it('takes a hiding and a reveal as newer versions', () => {
        const shown = snapshotFixture();
        const hidden = snapshotFixture({
            version: 18,
            standings: [],
            curtain: CURTAIN,
        });

        expect(isNewer(hidden, shown)).toBe(true);
        expect(isNewer(snapshotFixture({ version: 19 }), hidden)).toBe(true);
    });
});

describe('revealCountdown', () => {
    const reveal = '2026-12-14T18:00:00+08:00';
    const at = (iso: string): number => Date.parse(iso);

    it('counts down in whole minutes and never reveals by itself', () => {
        expect(revealCountdown(reveal, at('2026-12-14T16:30:00+08:00'))).toBe(
            'In 1 hour 30 minutes',
        );
        expect(revealCountdown(reveal, at('2026-12-14T17:00:00+08:00'))).toBe(
            'In 1 hour',
        );
        expect(revealCountdown(reveal, at('2026-12-14T17:59:01+08:00'))).toBe(
            'In 1 minute',
        );
        expect(revealCountdown(reveal, at('2026-12-14T18:00:00+08:00'))).toBe(
            'Revealing shortly',
        );
        expect(revealCountdown(reveal, at('2026-12-14T19:00:00+08:00'))).toBe(
            'Revealing shortly',
        );
    });
});

describe('the curtain on the page', () => {
    it('shows the headline, the message and the reveal time instead of the lanes', async () => {
        const markup = await page(
            snapshotFixture({
                standings: [],
                history: [],
                notes: [],
                curtain: {
                    ...CURTAIN,
                    message: 'Covered Court 1\nafter the parade',
                },
            }),
        );

        expect(markup).toContain('data-curtain');
        expect(markup).toContain('Results at the closing programme');
        expect(markup).toContain('Covered Court 1\nafter the parade');
        expect(markup).toContain('18:00');
        expect(markup).toContain('In 1 hour');
        expect(markup).not.toContain('class="pub-lanes"');
        expect(markup).not.toContain('No team has points yet.');
        expect(markup).toContain('Basketball');
    });

    it('says the reveal is near once the reveal time has passed', async () => {
        const markup = await page(
            snapshotFixture({
                standings: [],
                curtain: { ...CURTAIN, reveal_at: '2026-12-14T16:30:00+08:00' },
            }),
        );

        expect(markup).toContain('Revealing shortly');
    });

    it('links to the official results in a new tab without an opener', async () => {
        const markup = await page(
            snapshotFixture({
                standings: [],
                curtain: {
                    ...CURTAIN,
                    follow_url: 'https://www.facebook.com/thevoicepublication',
                },
            }),
        );

        expect(markup).toContain(
            'See the official results on The Voice Publication',
        );
        expect(markup).toContain(
            'href="https://www.facebook.com/thevoicepublication"',
        );
        expect(markup).toContain('target="_blank"');
        expect(markup).toContain('rel="noopener noreferrer"');
    });

    it('shows no link when the curtain has none', async () => {
        const markup = await page(
            snapshotFixture({ standings: [], curtain: CURTAIN }),
        );

        expect(markup).not.toContain('data-follow');
    });

    it('escapes a headline and a message that look like HTML', async () => {
        const markup = await page(
            snapshotFixture({
                standings: [],
                curtain: {
                    ...CURTAIN,
                    headline: '<b>Results</b>',
                    message: '<script>alert(1)</script>',
                },
            }),
        );

        expect(markup).toContain('&lt;b&gt;Results&lt;/b&gt;');
        expect(markup).toContain('&lt;script&gt;alert(1)&lt;/script&gt;');
        expect(markup).not.toContain('<script>alert(1)</script>');
    });

    it('keeps the anonymous ranks and points and leaves the race line out', async () => {
        const markup = await page(
            snapshotFixture({
                standings: anonymousRows(),
                history: [],
                notes: [],
                curtain: {
                    ...CURTAIN,
                    mode: 'anonymous',
                    headline: 'Who leads?',
                    reveal_at: null,
                },
            }),
        );

        expect(markup).toContain('Who leads?');
        expect(markup).toContain('Mystery team');
        expect(markup).toContain('26.3');
        expect(markup).not.toContain('pub-race-line');
        expect(markup).not.toContain('Red Lions');
    });
});

describe('mystery bibs', () => {
    it('draws a mystery bib in every anonymous lane, with no team code, name or colour', async () => {
        const markup = await render(Leaderboard, {
            rows: anonymousRows(),
            movement: {},
        });

        expect(markup.match(/pub-bib-mystery/g)).toHaveLength(5);
        expect(markup.match(/Mystery team/g)).toHaveLength(5);
        expect(markup).not.toContain('data-code=');

        for (const identity of ['BC', 'CEAT', 'Red Lions', '#C8102E']) {
            expect(markup).not.toContain(identity);
        }
    });
});
