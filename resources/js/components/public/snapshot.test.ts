import { describe, expect, it } from 'vitest';
import { awardWinner, row, snapshotFixture } from './fixtures';
import {
    awardPointsText,
    describeRanks,
    formatAgo,
    movementFor,
    ordinal,
    staleMinutes,
    formatClock,
    formatClock12,
    formatPoints,
    formatStamp,
    isFreshRelease,
    isNewer,
    parseSnapshot,
    plural,
    previousRanksFor,
    raceSummary,
    standingValue,
} from './snapshot';

function percentageFixture() {
    return snapshotFixture({
        scoring_method: 'percentage',
        standings: [
            row('CEAS', 1, 328, { score_percent: 50 }),
            row('BC', 2, 554, { score_percent: 43.75 }),
            row('CEAT', 3, 500, { score_percent: 40 }),
        ],
    });
}

describe('parseSnapshot', () => {
    it('keeps a team logo only when it is a team image of this site', () => {
        const logoOf = (logo: unknown): string | null | undefined => {
            const document = JSON.parse(JSON.stringify(snapshotFixture())) as {
                standings: { team: Record<string, unknown> }[];
            };

            document.standings[0].team.logo = logo;

            return parseSnapshot(document)?.standings[0]?.team?.logo;
        };

        expect(logoOf('/images/teams/bc.webp')).toBe('/images/teams/bc.webp');
        expect(logoOf(undefined)).toBeNull();
        expect(logoOf('https://example.com/images/teams/bc.webp')).toBeNull();
        expect(logoOf('/images/teams/../../evil.webp')).toBeNull();
        expect(logoOf('javascript:alert(1)')).toBeNull();
    });

    it('reads a snapshot published before teams replaced departments', () => {
        const current = snapshotFixture();
        const old = {
            ...current,
            standings: current.standings.map(({ team, ...rest }) => ({
                ...rest,
                department: {
                    code: team?.code,
                    name: team?.name,
                    team_name: team?.squad_name,
                    colors: team?.colors,
                },
            })),
        };

        expect(parseSnapshot(JSON.parse(JSON.stringify(old)))).toEqual(
            parseSnapshot(JSON.parse(JSON.stringify(current))),
        );
        expect(parseSnapshot(old)?.standings[0]?.team?.squad_name).toBe(
            current.standings[0]?.team?.squad_name,
        );
    });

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
            { ...base, standings: [{ ...first, team: null }] },
            {
                ...base,
                standings: [
                    {
                        ...first,
                        team: {
                            ...first.team,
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
                        team: { ...first.team, colors: null },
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

describe('parseSnapshot with an overall scoring method', () => {
    it('reads a document without a scoring method as accumulated points', () => {
        const document = JSON.parse(JSON.stringify(snapshotFixture()));

        delete document.scoring_method;
        for (const standing of document.standings) {
            delete standing.score_percent;
        }

        const parsed = parseSnapshot(document);

        expect(parsed?.scoring_method).toBe('accumulated');
        expect(
            parsed?.standings.map((standing) => standing.score_percent),
        ).toEqual([null, null, null, null, null]);
    });

    it('reads a percentage-based document with every overall score', () => {
        const document = JSON.parse(JSON.stringify(percentageFixture()));

        expect(parseSnapshot(document)).toEqual(percentageFixture());
    });

    it('refuses an unknown scoring method, a score that is not a number and a percentage row without a score', () => {
        const base = percentageFixture();

        expect(
            parseSnapshot({ ...base, scoring_method: 'weighted' }),
        ).toBeNull();
        expect(
            parseSnapshot({
                ...base,
                standings: [{ ...base.standings[0], score_percent: '50' }],
            }),
        ).toBeNull();
        expect(
            parseSnapshot({
                ...base,
                standings: [{ ...base.standings[0], score_percent: null }],
            }),
        ).toBeNull();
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

describe('live helpers', () => {
    it('words the age of the last check', () => {
        expect(formatAgo(0, 12_000)).toBe('12 s ago');
        expect(formatAgo(0, 180_000)).toBe('3 min ago');
        expect(formatAgo(0, 7_300_000)).toBe('2 h ago');
        expect(formatAgo(5_000, 1_000)).toBe('0 s ago');
    });

    it('reports staleness only past the threshold', () => {
        expect(staleMinutes(100_000, null)).toBeNull();
        expect(staleMinutes(100_000, 0)).toBeNull();
        expect(staleMinutes(300_000, 0)).toBe(5);
    });

    it('computes movement between two snapshots', () => {
        const before = snapshotFixture();
        const after = snapshotFixture({
            standings: [
                { ...before.standings[1], rank: 1 },
                { ...before.standings[0], rank: 2 },
                ...before.standings.slice(2),
            ],
        });

        expect(movementFor(before, after)).toEqual({ CEAT: 1, BC: -1 });
        expect(movementFor(null, after)).toEqual({});
        expect(movementFor(before, before)).toEqual({});
    });

    it('writes ordinals', () => {
        expect([1, 2, 3, 4, 11, 12, 13, 21, 22].map(ordinal)).toEqual([
            '1st',
            '2nd',
            '3rd',
            '4th',
            '11th',
            '12th',
            '13th',
            '21st',
            '22nd',
        ]);
    });
});

describe('raceSummary', () => {
    it('names the leader, the chaser and the margin in words', () => {
        expect(raceSummary([row('BC', 1, 27), row('CEAT', 2, 26.3)])).toBe(
            'Red Lions lead Orange Foxes by 0.7 points.',
        );
    });

    it('says when the leaders are level', () => {
        expect(
            raceSummary([
                row('BC', 1, 20, { tied: true }),
                row('CEAT', 1, 20, { tied: true }),
                row('CEAS', 3, 12),
            ]),
        ).toBe('Red Lions and Orange Foxes are level on 20.0 points.');
    });

    it('words the margin of a percentage-based edition in percentage points', () => {
        const rows = percentageFixture().standings;

        expect(raceSummary(rows, 'percentage')).toBe(
            'Black Manta Rays lead Red Lions by 6.25 percentage points.',
        );
        expect(raceSummary([rows[0]], 'percentage')).toBe(
            'Black Manta Rays have 50.00 percent.',
        );
        expect(standingValue(rows[1], 'percentage')).toBe(43.75);
        expect(standingValue(rows[1], 'accumulated')).toBe(554);
    });

    it('gives a lone team its points and stays empty without standings', () => {
        expect(raceSummary([row('BC', 1, 10)])).toBe(
            'Red Lions have 10.0 points.',
        );
        expect(raceSummary([])).toBe('');
    });
});

describe('isFreshRelease', () => {
    const released = '2026-12-14T16:05:00+08:00';
    const at = Date.parse(released);

    it('marks a release from the last half hour as fresh', () => {
        expect(isFreshRelease(released, at + 29 * 60_000)).toBe(true);
    });

    it('drops the mark after half an hour, for a future time and for a bad date', () => {
        expect(isFreshRelease(released, at + 30 * 60_000)).toBe(false);
        expect(isFreshRelease(released, at - 60_000)).toBe(false);
        expect(isFreshRelease('not a date', at)).toBe(false);
    });

    it('reads the daily points history and tolerates a missing or broken one', () => {
        const parsed = parseSnapshot(snapshotFixture());

        expect(parsed?.history.map((day) => day.day)).toEqual([
            '2026-12-12',
            '2026-12-13',
            '2026-12-14',
        ]);
        expect(parsed?.history[2].points[1]).toEqual({
            code: 'CEAT',
            points: 26.3,
        });
        expect(
            parseSnapshot(snapshotFixture({ history: undefined }))?.history,
        ).toEqual([]);
        expect(
            parseSnapshot(
                snapshotFixture({ history: [{ day: 'soon', points: [] }] }),
            )?.history,
        ).toEqual([]);
    });
});

describe('awards', () => {
    it('reads the awardees, an anonymous one without a team and a team one without a name', () => {
        const awards = [
            awardWinner(),
            awardWinner({ award: 'Best Speaker', code: null, points: 0 }),
            awardWinner({ award: 'Best Float', name: null }),
        ];
        const document = JSON.parse(
            JSON.stringify(snapshotFixture({ awards })),
        );

        expect(parseSnapshot(document)?.awards).toEqual(awards);
    });

    it('reads a snapshot without the key, or with a broken one, as no awardee', () => {
        const old = JSON.parse(JSON.stringify(snapshotFixture()));
        delete old.awards;

        expect(parseSnapshot(old)?.awards).toEqual([]);
        expect(
            parseSnapshot({ ...old, awards: [{ award: 'Best Debater' }] })
                ?.awards,
        ).toEqual([]);
        expect(
            parseSnapshot({
                ...old,
                awards: [awardWinner({ awarded_on: 'soon' })],
            })?.awards,
        ).toEqual([]);
    });

    it('shows no awardee behind the curtain', () => {
        const document = JSON.parse(
            JSON.stringify(
                snapshotFixture({
                    awards: [awardWinner()],
                    curtain: {
                        mode: 'curtain',
                        headline: 'Soon',
                        message: null,
                        reveal_at: null,
                    },
                }),
            ),
        );

        expect(parseSnapshot(document)?.awards).toEqual([]);
    });

    it('words the award points and nothing for a 0 point award', () => {
        expect(awardPointsText(7.5)).toBe('+7.5 points');
        expect(awardPointsText(0)).toBeNull();
    });
});

describe('formatClock12', () => {
    it('shows Manila time with AM or PM', () => {
        expect(formatClock12('2026-12-14T08:05:00Z')).toBe('4:05 PM');
        expect(formatClock12('2026-12-14T00:05:00+08:00')).toBe('12:05 AM');
        expect(formatClock12('2026-12-14T04:00:00Z')).toBe('12:00 PM');
        expect(formatClock12('soon')).toBe('');
    });
});
