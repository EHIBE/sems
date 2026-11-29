import { createSSRApp } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { describe, expect, it } from 'vitest';
import { awardWinner, ndduBranding, result } from './fixtures';
import TvControls from './TvControls.vue';
import TvSlide from './TvSlide.vue';
import type { SlideKind } from './tvSlides';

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
