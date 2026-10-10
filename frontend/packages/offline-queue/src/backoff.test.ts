import { describe, expect, it } from 'vite-plus/test';
import {
    backoffSeconds,
    noJitter,
    randomJitter,
    retryDelayMs,
} from './backoff';

describe('backoffSeconds', () => {
    it('follows 2, 5, 15, 30, 60 and then stays at 60', () => {
        const delays = [1, 2, 3, 4, 5, 6, 20].map((attempt) =>
            backoffSeconds(attempt),
        );

        expect(delays).toEqual([2, 5, 15, 30, 60, 60, 60]);
    });

    it('treats zero and negative attempts as the first attempt', () => {
        expect(backoffSeconds(0)).toBe(2);
        expect(backoffSeconds(-3)).toBe(2);
    });

    it('returns zero for an empty schedule', () => {
        expect(backoffSeconds(1, [])).toBe(0);
    });
});

describe('retryDelayMs', () => {
    it('converts the schedule to milliseconds', () => {
        expect(retryDelayMs(1, undefined, noJitter)).toBe(2000);
        expect(retryDelayMs(4, undefined, noJitter)).toBe(30_000);
    });

    it('uses Retry-After when it is longer than the backoff and ignores it when shorter', () => {
        expect(retryDelayMs(1, 90, noJitter)).toBe(90_000);
        expect(retryDelayMs(5, 10, noJitter)).toBe(60_000);
    });

    it('caps Retry-After at fifteen minutes and ignores invalid values', () => {
        expect(retryDelayMs(1, 86_400, noJitter)).toBe(900_000);
        expect(retryDelayMs(1, Number.NaN, noJitter)).toBe(2000);
        expect(retryDelayMs(1, -5, noJitter)).toBe(2000);
    });

    it('applies jitter to the schedule', () => {
        expect(retryDelayMs(2, undefined, (seconds) => seconds * 2)).toBe(
            10_000,
        );
    });
});

describe('randomJitter', () => {
    it('stays within plus or minus twenty percent', () => {
        expect(randomJitter(() => 0)(10)).toBeCloseTo(8);
        expect(randomJitter(() => 0.5)(10)).toBeCloseTo(10);
        expect(randomJitter(() => 1)(10)).toBeCloseTo(12);
    });
});
