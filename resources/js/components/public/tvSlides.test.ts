import { describe, expect, it } from 'vitest';
import {
    FALLBACK_SLIDE,
    parseSlides,
    parseUpcoming,
    playable,
    slideKey,
    stepIndex,
    type TvSlide,
} from './tvSlides';

const standings = {
    kind: 'standings',
    image_url: null,
    image_alt: null,
    duration_ms: 25000,
};
const results = { ...standings, kind: 'latest_results', duration_ms: 15000 };
const ad = {
    kind: 'image',
    image_url: 'https://sems.test/slides/a.png',
    image_alt: 'Bookstore sale',
    duration_ms: 10000,
};

const context = { hasResults: true, failedImages: new Set<string>() };

describe('parseSlides', () => {
    it('keeps valid slides in order and maps them to the client shape', () => {
        expect(parseSlides([standings, ad])).toEqual([
            FALLBACK_SLIDE,
            {
                kind: 'image',
                imageUrl: 'https://sems.test/slides/a.png',
                imageAlt: 'Bookstore sale',
                durationMs: 10000,
            },
        ]);
    });

    it('drops unknown kinds, bad durations and image slides without a url or alt text', () => {
        expect(
            parseSlides([
                standings,
                { ...standings, kind: 'video' },
                { ...results, duration_ms: 4999 },
                { ...results, duration_ms: 120001 },
                { ...results, duration_ms: 7500.5 },
                { ...ad, image_alt: ' ' },
                { ...ad, image_url: null },
                'standings',
                null,
            ]),
        ).toEqual([FALLBACK_SLIDE]);
    });

    it('strips image fields from a built-in slide', () => {
        expect(
            parseSlides([{ ...results, image_url: '/x.png', image_alt: 'x' }]),
        ).toEqual([
            FALLBACK_SLIDE,
            {
                kind: 'latest_results',
                imageUrl: null,
                imageAlt: null,
                durationMs: 15000,
            },
        ]);
    });

    it('falls back to the standings slide for an empty or invalid prop', () => {
        expect(parseSlides(undefined)).toEqual([FALLBACK_SLIDE]);
        expect(parseSlides({ kind: 'standings' })).toEqual([FALLBACK_SLIDE]);
        expect(parseSlides([ad])[0]).toEqual(FALLBACK_SLIDE);
    });
});

describe('playable', () => {
    const list = parseSlides([standings, results, ad]);

    it('skips latest results when there is nothing to show', () => {
        expect(
            playable(list, { ...context, hasResults: false }).map(
                (slide) => slide.kind,
            ),
        ).toEqual(['standings', 'image']);
    });

    it('skips an image that failed to load', () => {
        expect(
            playable(list, {
                ...context,
                failedImages: new Set(['https://sems.test/slides/a.png']),
            }).map((slide) => slide.kind),
        ).toEqual(['standings', 'latest_results']);
    });

    it('is never empty', () => {
        expect(playable([], context)).toEqual([FALLBACK_SLIDE]);
    });
});

describe('stepIndex', () => {
    const list: TvSlide[] = parseSlides([standings, results, ad]);
    const keys = list.map(slideKey);

    it('moves forward and back and loops at both ends', () => {
        expect(stepIndex(list, keys[0], 0, 1)).toBe(1);
        expect(stepIndex(list, keys[2], 2, 1)).toBe(0);
        expect(stepIndex(list, keys[0], 0, -1)).toBe(2);
    });

    it('continues from the same place when the current slide left the list', () => {
        const shorter = [list[0], list[2]];

        expect(stepIndex(shorter, keys[1], 1, 1)).toBe(1);
        expect(stepIndex(shorter, keys[1], 1, -1)).toBe(0);
    });

    it('follows the current slide to its new place after a reorder', () => {
        const reordered = [list[2], list[0], list[1]];

        expect(stepIndex(reordered, keys[0], 0, 1)).toBe(2);
    });
});

describe('parseUpcoming', () => {
    const session = {
        event: 'Basketball',
        label: 'Game 2',
        starts_at: '2026-12-14T07:30:00+00:00',
        ends_at: null,
        venue: 'Covered Court 1',
        open_to_public: false,
    };

    it('maps each session to the client shape', () => {
        expect(parseUpcoming([session])).toEqual([
            {
                event: 'Basketball',
                label: 'Game 2',
                startsAt: '2026-12-14T07:30:00+00:00',
                endsAt: null,
                venue: 'Covered Court 1',
                isOpenToPublic: false,
            },
        ]);
    });

    it('drops a session without a name, a valid start or the public flag, and reads a bad prop as empty', () => {
        expect(
            parseUpcoming([
                { ...session, event: ' ' },
                { ...session, starts_at: 'soon' },
                { ...session, open_to_public: 'yes' },
                'Basketball',
            ]),
        ).toEqual([]);
        expect(parseUpcoming(undefined)).toEqual([]);
    });
});
