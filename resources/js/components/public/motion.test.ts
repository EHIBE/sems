import { describe, expect, it } from 'vitest';
import {
    activeSection,
    calm,
    clamp,
    easeOut,
    laneScale,
    laneShare,
    readingLine,
    scrollRatio,
    tween,
} from './motion';

describe('motion helpers', () => {
    it('clamps and eases between zero and one', () => {
        expect(clamp(5, 0, 1)).toBe(1);
        expect(clamp(-2, 0, 1)).toBe(0);
        expect(easeOut(0)).toBe(0);
        expect(easeOut(1)).toBe(1);
        expect(easeOut(0.5)).toBeGreaterThan(0.5);
        expect(easeOut(2)).toBe(1);
    });

    it('tweens to the exact target at the end', () => {
        expect(tween(0, 27, 0)).toBe(0);
        expect(tween(0, 27, 1)).toBe(27);
        expect(tween(0, 27, 0.5)).toBeGreaterThan(0);
        expect(tween(0, 27, 0.5)).toBeLessThan(27);
    });

    it('measures scroll progress without dividing by zero', () => {
        expect(scrollRatio(0, 2000, 800)).toBe(0);
        expect(scrollRatio(600, 2000, 800)).toBe(0.5);
        expect(scrollRatio(5000, 2000, 800)).toBe(1);
        expect(scrollRatio(10, 500, 800)).toBe(0);
    });

    it('picks the last section whose top passed the reading line', () => {
        const sections = [
            { id: 'standings', top: -300 },
            { id: 'results', top: 120 },
            { id: 'faq', top: 900 },
        ];

        expect(activeSection(sections, 200)).toBe('results');
        expect(activeSection(sections, 50)).toBe('standings');
        expect(activeSection([{ id: 'faq', top: 400 }], 100)).toBe('');
    });

    it('keeps the reading line near the top in a tall viewport', () => {
        const sections = [
            { id: 'standings', top: 64 },
            { id: 'results', top: 921 },
        ];

        expect(readingLine(800)).toBe(240);
        expect(readingLine(600)).toBe(180);
        expect(readingLine(4000)).toBe(240);
        expect(activeSection(sections, readingLine(800))).toBe('standings');
        expect(activeSection(sections, readingLine(4000))).toBe('standings');
    });

    it('places a lane marker by share of the leading points', () => {
        expect(laneShare(13.5, 27)).toBe(0.5);
        expect(laneShare(27, 27)).toBe(1);
        expect(laneShare(0, 0)).toBe(0);
        expect(laneShare(40, 27)).toBe(1);
    });

    it('starts the scale below the last team when every team is in the upper half, with round ticks', () => {
        expect(laneScale([130, 113, 111, 110, 104])).toEqual({
            low: 90,
            high: 130,
            ticks: [90, 100, 110, 120, 130],
        });
    });

    it('starts the scale at zero when a team is in the lower half, or nobody has points', () => {
        expect(laneScale([27, 20, 5])).toEqual({
            low: 0,
            high: 27,
            ticks: [0, 10, 20],
        });
        expect(laneScale([50, 40])).toEqual({
            low: 37.5,
            high: 50,
            ticks: [37.5, 40, 42.5, 45, 47.5, 50],
        });
        expect(laneScale([0, 0])).toEqual({ low: 0, high: 0, ticks: [] });
        expect(laneScale([])).toEqual({ low: 0, high: 0, ticks: [] });
    });

    it('keeps a lone or tied leader at the end of the scale', () => {
        const tied = laneScale([12, 12]);

        expect(tied.high).toBe(12);
        expect(laneShare(12 - tied.low, tied.high - tied.low)).toBe(1);
    });

    it('treats a missing media query API as reduced motion', () => {
        expect(calm()).toBe(true);
    });
});
