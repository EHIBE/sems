import { describe, expect, it } from 'vitest';
import { snapshotFixture } from './fixtures';
import {
    describeRanks,
    formatClock,
    formatPoints,
    formatStamp,
    isNewer,
    parseSnapshot,
    plural,
    previousRanksFor,
} from './snapshot';

describe('parseSnapshot', () => {
    it('accepts the document of docs/14', () => {
        const document = JSON.parse(JSON.stringify(snapshotFixture()));

        expect(parseSnapshot(document)).toEqual(snapshotFixture());
    });

    it('accepts an empty document', () => {
        const empty = snapshotFixture({ standings: [], recent: [], notes: [] });

        expect(parseSnapshot(JSON.parse(JSON.stringify(empty)))).toEqual(empty);
    });

    it('refuses what is not an object', () => {
        for (const value of [null, undefined, 3, 'text', [], true]) {
            expect(parseSnapshot(value)).toBeNull();
        }
    });

    it.each([
        'edition',
        'generated_at',
        'version',
        'final',
        'standings',
        'recent',
        'notes',
    ] as const)('refuses a document without %s', (key) => {
        const document = Object.fromEntries(
            Object.entries(snapshotFixture()).filter(([name]) => name !== key),
        );

        expect(parseSnapshot(document)).toBeNull();
    });

    it('refuses wrong types and impossible values', () => {
        const base = snapshotFixture();
        const first = base.standings[0];
        const invalid: unknown[] = [
            { ...base, version: '17' },
            { ...base, version: 1.5 },
            { ...base, final: 'no' },
            { ...base, generated_at: 'yesterday' },
            { ...base, standings: {} },
            { ...base, standings: [{ ...first, points: '27.0' }] },
            { ...base, standings: [{ ...first, points: null }] },
            { ...base, standings: [{ ...first, rank: 'first' }] },
            { ...base, standings: [{ ...first, department: null }] },
            {
                ...base,
                standings: [
                    {
                        ...first,
                        department: {
                            ...first.department,
                            colors: { fill: 3, text: null, outline: null },
                        },
                    },
                ],
            },
            {
                ...base,
                standings: [
                    {
                        ...first,
                        department: { ...first.department, colors: null },
                    },
                ],
            },
            { ...base, standings: [{ ...first, tied: 'yes' }] },
            { ...base, recent: [{ ...base.recent[0], ranks: 'BC' }] },
            { ...base, recent: [{ ...base.recent[0], released_at: 'soon' }] },
            { ...base, recent: [{ ...base.recent[0], corrected: 1 }] },
            { ...base, recent: [{ ...base.recent[0], previous_ranks: null }] },
            { ...base, notes: [3] },
        ];

        for (const document of invalid) {
            expect(parseSnapshot(document)).toBeNull();
        }
    });
});

describe('isNewer', () => {
    it('accepts the first document and an equal or newer version', () => {
        const current = snapshotFixture({ version: 5 });

        expect(isNewer(current, null)).toBe(true);
        expect(isNewer(snapshotFixture({ version: 5 }), current)).toBe(true);
        expect(isNewer(snapshotFixture({ version: 6 }), current)).toBe(true);
    });

    it('refuses an older version of the same edition', () => {
        expect(
            isNewer(
                snapshotFixture({ version: 4 }),
                snapshotFixture({ version: 5 }),
            ),
        ).toBe(false);
    });

    it('accepts any version of another edition', () => {
        const next = snapshotFixture({
            version: 1,
            edition: { name: 'NDDU Intramurals 2027', year: 2027 },
        });

        expect(isNewer(next, snapshotFixture({ version: 40 }))).toBe(true);
    });
});

describe('formatting', () => {
    it('shows points with one decimal', () => {
        expect(formatPoints(27)).toBe('27.0');
        expect(formatPoints(26.3)).toBe('26.3');
        expect(formatPoints(0.5)).toBe('0.5');
        expect(formatPoints(0)).toBe('0.0');
    });

    it('shows the clock of Manila whatever the offset of the input', () => {
        expect(formatClock('2026-12-14T16:05:00+08:00')).toBe('16:05');
        expect(formatClock('2026-12-14T08:05:00Z')).toBe('16:05');
        expect(formatClock('2026-12-14T00:05:00-08:00')).toBe('16:05');
    });

    it('shows midnight as 00 and not 24', () => {
        expect(formatClock('2026-12-14T00:05:00+08:00')).toBe('00:05');
    });

    it('shows only the clock for today and the date for another day', () => {
        const now = Date.parse('2026-12-14T20:00:00+08:00');

        expect(formatStamp('2026-12-14T16:05:00+08:00', now)).toBe('16:05');
        expect(formatStamp('2026-12-13T23:59:00+08:00', now)).toBe(
            'Dec 13, 23:59',
        );
    });

    it('decides the day in Manila and not in the browser zone', () => {
        const now = Date.parse('2026-12-14T17:00:00Z');

        expect(formatStamp('2026-12-15T00:30:00+08:00', now)).toBe('00:30');
    });

    it('shows nothing for a time it cannot read', () => {
        expect(formatStamp('soon', Date.now())).toBe('');
        expect(formatClock('soon')).toBe('');
    });

    it('describes ranks and counts', () => {
        expect(
            describeRanks([
                { rank: 1, code: 'BC' },
                { rank: 2, code: 'CEAT' },
            ]),
        ).toBe('1 BC, 2 CEAT');
        expect(plural(1, 'event')).toBe('1 event');
        expect(plural(3, 'event')).toBe('3 events');
        expect(plural(0, 'event')).toBe('0 events');
    });
});

describe('previousRanksFor', () => {
    const corrected = snapshotFixture().recent[1];
    const releasedMs = Date.parse(corrected.released_at);

    it('keeps the previous ranks for less than 24 hours', () => {
        expect(previousRanksFor(corrected, releasedMs)).toHaveLength(5);
        expect(
            previousRanksFor(corrected, releasedMs + 86_399_000),
        ).toHaveLength(5);
    });

    it('drops them from 24 hours on', () => {
        expect(previousRanksFor(corrected, releasedMs + 86_400_000)).toEqual(
            [],
        );
        expect(previousRanksFor(corrected, releasedMs + 90_000_000)).toEqual(
            [],
        );
    });

    it('honours another window', () => {
        expect(previousRanksFor(corrected, releasedMs + 3_600_000, 1)).toEqual(
            [],
        );
        expect(
            previousRanksFor(corrected, releasedMs + 3_599_000, 1),
        ).toHaveLength(5);
    });

    it('shows nothing for a ranking that was not corrected or has no previous ranks', () => {
        expect(
            previousRanksFor({ ...corrected, corrected: false }, releasedMs),
        ).toEqual([]);
        expect(
            previousRanksFor({ ...corrected, previous_ranks: [] }, releasedMs),
        ).toEqual([]);
        expect(
            previousRanksFor({ ...corrected, released_at: 'soon' }, releasedMs),
        ).toEqual([]);
    });
});
