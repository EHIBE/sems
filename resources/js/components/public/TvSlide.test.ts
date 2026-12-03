import { createSSRApp } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { describe, expect, it } from 'vitest';
import { awardWinner, ndduBranding, result } from './fixtures';
import TvControls from './TvControls.vue';
import TvSlide from './TvSlide.vue';
import type { SlideKind, UpcomingSession } from './tvSlides';

async function render(
    kind: SlideKind,
    imageUrl: string | null = null,
    awards = [] as ReturnType<typeof awardWinner>[],
): Promise<string> {
    return renderToString(
        createSSRApp(TvSlide, {
            slide: {
                kind,
                imageUrl,
                imageAlt:
                    imageUrl === null ? null : 'Bookstore "sale" <b>now</b>',
                durationMs: 10000,
            },
            branding: ndduBranding(),
            title: 'NDDU Intramurals 2026',
            results: [result('Basketball', '2026-12-14T15:00:00+08:00')],
            teams: {},
            nowMs: Date.parse('2026-12-14T16:10:00+08:00'),
            awards,
        }),
    );
}

describe('TvSlide', () => {
    it('shows an uploaded image full bleed with its escaped alt text', async () => {
        const markup = await render('image', '/slides/a.png');

        expect(markup).toContain('src="/slides/a.png"');
        expect(markup).toContain(
            'alt="Bookstore &quot;sale&quot; &lt;b&gt;now&lt;/b&gt;"',
        );
        expect(markup).not.toContain('<b>now</b>');
    });

    it('lists the latest released results', async () => {
        const markup = await render('latest_results');

        expect(markup).toContain('Latest results');
        expect(markup).toContain('Basketball');
        expect(markup).toContain('Released 15:00');
        expect(markup.indexOf('1st')).toBeLessThan(markup.indexOf('2nd'));
        expect(markup.indexOf('2nd')).toBeLessThan(markup.indexOf('3rd'));
        expect(markup).not.toContain('4th');
    });

    it('lists the awardees after the results with the winner and the points, escaped', async () => {
        const markup = await render('latest_results', null, [
            awardWinner({ name: '<b>Juan</b>' }),
            awardWinner({ award: 'Best Speaker', code: null, points: 0 }),
            awardWinner({ award: 'Best Anchor' }),
        ]);

        expect(markup).toContain('Best Debater');
        expect(markup).toContain('+75.0 points');
        expect(markup).toContain('&lt;b&gt;Juan&lt;/b&gt;');
        expect(markup).toContain('Best Speaker');
        expect(markup).not.toContain('Best Anchor');
        expect(markup.indexOf('Basketball')).toBeLessThan(
            markup.indexOf('Best Debater'),
        );
    });

    it('introduces SEMS with the verifier from the branding and the edition', async () => {
        const markup = await render('sems_intro');

        expect(markup).toContain(
            'SEMS, the Scoring and Event Monitoring System',
        );
        expect(markup).toContain('COA alone verifies them.');
        expect(markup.match(/class="pub-slide-step"/g)).toHaveLength(3);
        expect(markup).toContain('NDDU Intramurals 2026');
    });

    it('shows the four partners in order with their logos', async () => {
        const markup = await render('partners');
        const order = [
            'Junior Programmers Group',
            'Supreme Student Government',
            'Commission on Audit',
            'The Voice Publication',
        ].map((name) => markup.indexOf(`<span>${name}</span>`));

        expect(markup).toContain('An official partnership of');
        expect(order.every((at) => at > -1)).toBe(true);
        expect([...order].sort((a, b) => a - b)).toEqual(order);
        expect(markup.match(/<img /g)).toHaveLength(4);
    });

    it('credits the builder with the existing credit line', async () => {
        const markup = await render('credits');

        expect(markup).toContain('<span>Made by</span> JPG');
        expect(markup).toContain('Junior Programmers Group');
        expect(markup).toContain('Builds and operates SEMS');
    });
});

describe('TvSlide coming up', () => {
    function session(
        event: string,
        startsAt: string,
        endsAt: string | null = null,
        extra: Partial<UpcomingSession> = {},
    ): UpcomingSession {
        return {
            event,
            label: null,
            startsAt,
            endsAt,
            venue: null,
            isOpenToPublic: true,
            ...extra,
        };
    }

    async function renderUpcoming(
        upcoming: UpcomingSession[],
    ): Promise<string> {
        return renderToString(
            createSSRApp(TvSlide, {
                slide: {
                    kind: 'upcoming_events',
                    imageUrl: null,
                    imageAlt: null,
                    durationMs: 15000,
                },
                branding: ndduBranding(),
                title: 'NDDU Intramurals 2026',
                results: [],
                teams: {},
                nowMs: Date.parse('2026-12-14T16:10:00+08:00'),
                upcoming,
            }),
        );
    }

    it('lists the sessions under way and to come with their Manila time, details and tags', async () => {
        const markup = await renderUpcoming([
            session(
                'Ended',
                '2026-12-14T15:00:00+08:00',
                '2026-12-14T16:10:00+08:00',
            ),
            session(
                'Basketball',
                '2026-12-14T16:00:00+08:00',
                '2026-12-14T17:00:00+08:00',
                {
                    label: 'Game 2',
                    venue: 'Covered Court 1',
                },
            ),
            session('Chess', '2026-12-14T17:30:00+08:00', null, {
                isOpenToPublic: false,
            }),
            session('Choir', '2026-12-15T09:00:00+08:00'),
        ]);

        expect(markup).toContain('Coming up');
        expect(markup).not.toContain('Ended');
        expect(markup).toContain('>16:00</time>');
        expect(markup).toContain('Game 2, Covered Court 1');
        expect(markup.match(/Under way/g)).toHaveLength(1);
        expect(markup).toContain('>17:30</time>');
        expect(markup).toContain('Closed to the public');
        expect(markup).toContain('>Dec 15, 09:00</time>');
        expect(markup.indexOf('Basketball')).toBeLessThan(
            markup.indexOf('Chess'),
        );
    });

    it('shows at most six sessions', async () => {
        const markup = await renderUpcoming(
            Array.from({ length: 8 }, (_, index) =>
                session(
                    `Event ${index + 1}`,
                    `2026-12-14T${17 + index}:00:00+08:00`,
                ),
            ),
        );

        expect(markup).toContain('Event 6');
        expect(markup).not.toContain('Event 7');
    });

    it('says so when nothing else is scheduled, and escapes a hostile event name', async () => {
        expect(await renderUpcoming([])).toContain(
            'Nothing else is scheduled today.',
        );

        const markup = await renderUpcoming([
            session(
                '<img src=x onerror=alert(1)>',
                '2026-12-14T17:00:00+08:00',
            ),
        ]);

        expect(markup).toContain('&lt;img src=x onerror=alert(1)&gt;');
        expect(markup).not.toContain('<img src=x');
    });
});

describe('TvControls', () => {
    it('labels every control in words, not only by state colour', async () => {
        const markup = await renderToString(
            createSSRApp(TvControls, {
                position: 2,
                count: 6,
                isPaused: true,
                isFullscreen: false,
            }),
        );

        for (const label of [
            'Previous',
            'Play',
            'Next',
            'Slide 2 of 6',
            'Full screen',
            'Exit TV mode',
        ]) {
            expect(markup).toContain(label);
        }
        expect(markup).toContain('aria-pressed="true"');
    });
});
