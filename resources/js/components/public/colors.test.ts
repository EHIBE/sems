import { describe, expect, it } from 'vitest';
import {
    chipPaint,
    contrastRatio,
    MINIMUM_TEXT_CONTRAST,
    readableText,
    safeHex,
    stripePaint,
} from './colors';

describe('safeHex', () => {
    it('accepts six digit colors in any case and normalises them', () => {
        expect(safeHex('#c8102e')).toBe('#C8102E');
        expect(safeHex('#FFFFFF')).toBe('#FFFFFF');
    });

    it('refuses anything else, so no style rule can be injected', () => {
        for (const value of [
            null,
            undefined,
            '',
            'red',
            '#FFF',
            '#GGGGGG',
            '#12345678',
            'red; background: url(//evil)',
            '#FFFFFF; display:none',
            'url(javascript:alert(1))',
            'var(--x)',
        ]) {
            expect(safeHex(value)).toBeNull();
        }
    });
});

describe('contrastRatio', () => {
    it('is 21 between black and white and 1 between equal colors', () => {
        expect(contrastRatio('#000000', '#FFFFFF')).toBeCloseTo(21, 5);
        expect(contrastRatio('#336699', '#336699')).toBeCloseTo(1, 5);
    });

    it('matches the ratios published in docs/16', () => {
        expect(contrastRatio('#C8102E', '#FFFFFF')).toBeCloseTo(5.88, 1);
        expect(contrastRatio('#F26B0F', '#000000')).toBeCloseTo(6.89, 1);
        expect(contrastRatio('#FFD400', '#000000')).toBeCloseTo(14.67, 1);
    });
});

describe('readableText', () => {
    it('keeps the preferred text color when it is readable', () => {
        expect(readableText('#C8102E', '#FFFFFF')).toBe('#FFFFFF');
        expect(readableText('#FFD400', '#000000')).toBe('#000000');
    });

    it('replaces a preferred color that is not readable', () => {
        expect(readableText('#FFD400', '#FFFFFF')).toBe('#000000');
        expect(readableText('#111111', '#222222')).toBe('#FFFFFF');
    });

    it('chooses black or white when there is no preferred color', () => {
        expect(readableText('#FFFFFF', null)).toBe('#000000');
        expect(readableText('#0A0A0A', null)).toBe('#FFFFFF');
    });

    it('has no answer without a usable fill', () => {
        expect(readableText(null, '#000000')).toBeNull();
        expect(readableText('red', '#000000')).toBeNull();
    });

    it('always reaches the required contrast', () => {
        for (const fill of [
            '#C8102E',
            '#111111',
            '#F26B0F',
            '#FFFFFF',
            '#FFD400',
            '#029347',
            '#777777',
        ]) {
            const text = readableText(fill, null);

            expect(text).not.toBeNull();
            expect(
                contrastRatio(fill, text ?? '#000000'),
            ).toBeGreaterThanOrEqual(MINIMUM_TEXT_CONTRAST);
        }
    });
});

describe('chipPaint', () => {
    it('paints the five departments of the docs with readable text', () => {
        const departments: Array<[string, string, string | null]> = [
            ['#C8102E', '#FFFFFF', null],
            ['#111111', '#FFFFFF', null],
            ['#F26B0F', '#000000', null],
            ['#FFFFFF', '#000000', '#6B7280'],
            ['#FFD400', '#000000', '#8A6D00'],
        ];

        for (const [fill, text, outline] of departments) {
            const paint = chipPaint(fill, text, outline);

            expect(paint.backgroundColor).toBe(fill);
            expect(paint.color).toBe(text);
            expect(paint.borderColor).toBe(outline ?? undefined);
        }
    });

    it('fixes unreadable text', () => {
        expect(chipPaint('#FFD400', '#FFFFFF', null).color).toBe('#000000');
    });

    it('paints nothing from a color it cannot trust', () => {
        expect(chipPaint('red; x', 'blue', 'green')).toEqual({});
        expect(chipPaint(null, null, '#6B7280')).toEqual({
            borderColor: '#6B7280',
        });
    });
});

describe('stripePaint', () => {
    it('paints the stripe from the fill and keeps the outline for light teams', () => {
        expect(
            stripePaint({ fill: '#c8102e', text: '#FFFFFF', outline: null }),
        ).toEqual({ backgroundColor: '#C8102E' });
        expect(
            stripePaint({
                fill: '#FFFFFF',
                text: '#000000',
                outline: '#6B7280',
            }),
        ).toEqual({ backgroundColor: '#FFFFFF', borderColor: '#6B7280' });
    });

    it('paints no stripe without a trusted fill', () => {
        expect(stripePaint(null)).toBeUndefined();
        expect(
            stripePaint({ fill: 'red; x', text: null, outline: '#6B7280' }),
        ).toBeUndefined();
    });
});
