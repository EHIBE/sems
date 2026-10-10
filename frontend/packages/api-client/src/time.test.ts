import { describe, expect, it } from 'vite-plus/test';
import {
    formatManila,
    isApiTimestamp,
    parseApiTimestamp,
    toManilaIso,
} from './time';

describe('parseApiTimestamp', () => {
    it('reads the +08:00 offset the API sends', () => {
        const parsed = parseApiTimestamp('2026-12-14T14:02:14+08:00');

        expect(parsed?.toISOString()).toBe('2026-12-14T06:02:14.000Z');
    });

    it('reads Z, negative offsets and fractions', () => {
        expect(parseApiTimestamp('2026-12-14T06:02:14Z')?.toISOString()).toBe(
            '2026-12-14T06:02:14.000Z',
        );
        expect(
            parseApiTimestamp('2026-12-14T01:02:14-05:00')?.toISOString(),
        ).toBe('2026-12-14T06:02:14.000Z');
        expect(
            parseApiTimestamp(
                '2026-12-14T14:02:14.123456+08:00',
            )?.toISOString(),
        ).toBe('2026-12-14T06:02:14.123Z');
    });

    it.each([
        ['no offset', '2026-12-14T14:02:14'],
        ['date only', '2026-12-14'],
        ['month 13', '2026-13-14T14:02:14+08:00'],
        ['february 30', '2026-02-30T14:02:14+08:00'],
        ['hour 24', '2026-12-14T24:00:00+08:00'],
        ['minute 60', '2026-12-14T14:60:00+08:00'],
        ['offset hour 24', '2026-12-14T14:00:00+24:00'],
        ['offset minute 60', '2026-12-14T14:00:00+08:60'],
        ['text', 'tomorrow'],
        ['empty', ''],
    ])('rejects %s', (_label, value) => {
        expect(parseApiTimestamp(value)).toBeNull();
        expect(isApiTimestamp(value)).toBe(false);
    });
});

describe('toManilaIso', () => {
    it('keeps the +08:00 offset for any instant', () => {
        expect(toManilaIso(new Date('2026-12-14T06:02:14.000Z'))).toBe(
            '2026-12-14T14:02:14+08:00',
        );
        expect(toManilaIso(new Date('2026-12-14T17:30:00.000Z'))).toBe(
            '2026-12-15T01:30:00+08:00',
        );
    });

    it('round-trips what the API sends', () => {
        const wire = '2026-12-14T14:02:14+08:00';
        const parsed = parseApiTimestamp(wire);

        expect(parsed).not.toBeNull();
        expect(toManilaIso(parsed ?? new Date(0))).toBe(wire);
    });

    it('refuses an invalid date', () => {
        expect(() => toManilaIso(new Date('nope'))).toThrow(RangeError);
    });
});

describe('formatManila', () => {
    const instant = new Date('2026-12-14T06:02:14.000Z');

    it('formats the display styles in Manila time', () => {
        expect(formatManila(instant)).toBe('14 Dec 2026 14:02');
        expect(formatManila(instant, 'datetime')).toBe('14 Dec 2026 14:02');
        expect(formatManila(instant, 'date')).toBe('14 Dec 2026');
        expect(formatManila(instant, 'time')).toBe('14:02');
        expect(formatManila(instant, 'iso')).toBe('2026-12-14T14:02:14+08:00');
    });

    it('crosses midnight correctly', () => {
        expect(formatManila(new Date('2026-12-31T16:30:00.000Z'), 'date')).toBe(
            '1 Jan 2027',
        );
    });

    it('does not throw on an invalid date', () => {
        expect(formatManila(new Date('nope'))).toBe('Invalid date');
    });
});
