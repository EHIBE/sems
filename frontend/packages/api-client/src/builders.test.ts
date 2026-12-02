import { describe, expect, it } from 'vite-plus/test';
import {
    buildChangePasswordPayload,
    buildEditResultPayload,
    buildForfeitPayload,
    buildJudgeLoginPayload,
    buildJudgeScoresPayload,
    buildNewResultPayload,
    buildVolunteerLoginPayload,
    fromThousandths,
    normalizeRawScore,
    normalizeRemarks,
    normalizeScore,
    toThousandths,
    type NewResultDraft,
} from './builders';
import { PayloadBuildError } from './errors';
import { CLIENT_UUID } from './testing/fixtures';

function draft(overrides: Partial<NewResultDraft> = {}): NewResultDraft {
    return {
        clientUuid: CLIENT_UUID,
        roundId: null,
        clientCreatedAt: new Date('2026-12-14T06:02:11.000Z'),
        entries: [
            { eventEntryId: 11, status: 'competing', rank: 1, rawScore: '78' },
            { eventEntryId: 12, status: 'competing', rank: 2, rawScore: 71.5 },
            { eventEntryId: 13, status: 'forfeit', rank: null, rawScore: null },
        ],
        remarks: '  Match ended on time ',
        photosExpected: 2,
        ...overrides,
    };
}

function failure(run: () => unknown): PayloadBuildError {
    try {
        run();
    } catch (error) {
        if (error instanceof PayloadBuildError) {
            return error;
        }

        throw error;
    }

    throw new Error('Expected a PayloadBuildError.');
}

describe('raw score conversion', () => {
    it.each([
        ['78', 78],
        [' 71.5 ', 71.5],
        ['0.125', 0.125],
        ['99999.999', 99999.999],
        ['0', 0],
        [78, 78],
        [71.5, 71.5],
        [0.125, 0.125],
        [1.005, 1.005],
        [0.1 + 0.2, 0.3],
    ])('%s -> %s', (input, expected) => {
        expect(normalizeRawScore(input)).toBe(expected);
    });

    it.each([[null], [undefined], [''], ['   ']])(
        'treats %s as no score',
        (input) => {
            expect(normalizeRawScore(input)).toBeNull();
        },
    );

    it.each([
        ['four decimals as text', '1.2345'],
        ['four decimals as number', 1.2345],
        ['negative', -1],
        ['negative text', '-1'],
        ['above the maximum', 100000],
        ['above the maximum text', '100000'],
        ['six integer digits', '123456'],
        ['comma decimal', '71,5'],
        ['exponent', '1e3'],
        ['words', 'many'],
        ['NaN', Number.NaN],
        ['Infinity', Number.POSITIVE_INFINITY],
    ])('rejects %s', (_label, input) => {
        const error = failure(() =>
            normalizeRawScore(input, 'entries.0.raw_score'),
        );

        expect(error.field).toBe('entries.0.raw_score');
    });

    it('converts exactly to thousandths and back', () => {
        expect(toThousandths(71.5)).toBe(71500);
        expect(toThousandths(0.125)).toBe(125);
        expect(toThousandths(1.005)).toBe(1005);
        expect(fromThousandths(71500)).toBe(71.5);
        expect(fromThousandths(toThousandths(8.675))).toBe(8.675);
    });

    it('requires a value for a judge score', () => {
        expect(normalizeScore('8.5')).toBe(8.5);
        expect(failure(() => normalizeScore('')).field).toBe('value');
    });
});

describe('normalizeRemarks', () => {
    it('trims and turns blank into null', () => {
        expect(normalizeRemarks('  Sheet signed ')).toBe('Sheet signed');
        expect(normalizeRemarks('   ')).toBeNull();
        expect(normalizeRemarks(null)).toBeNull();
        expect(normalizeRemarks(undefined)).toBeNull();
    });
});

describe('buildNewResultPayload', () => {
    it('builds the documented create body', () => {
        expect(buildNewResultPayload(draft())).toEqual({
            client_uuid: CLIENT_UUID,
            round_id: null,
            client_created_at: '2026-12-14T14:02:11+08:00',
            entries: [
                {
                    event_entry_id: 11,
                    status: 'competing',
                    rank: 1,
                    raw_score: 78,
                },
                {
                    event_entry_id: 12,
                    status: 'competing',
                    rank: 2,
                    raw_score: 71.5,
                },
                {
                    event_entry_id: 13,
                    status: 'forfeit',
                    rank: null,
                    raw_score: null,
                },
            ],
            remarks: 'Match ended on time',
            photos_expected: 2,
        });
    });

    it('serialises raw scores as exact JSON numbers', () => {
        const json = JSON.stringify(buildNewResultPayload(draft()));

        expect(json).toContain('"raw_score":78');
        expect(json).toContain('"raw_score":71.5');
    });

    it('sends period scores only for the entries that carry them', () => {
        const payload = buildNewResultPayload(
            draft({
                entries: [
                    {
                        eventEntryId: 11,
                        status: 'competing',
                        rank: 1,
                        rawScore: 2,
                        periodScores: [25, 25],
                    },
                    {
                        eventEntryId: 12,
                        status: 'competing',
                        rank: 2,
                        rawScore: null,
                        periodScores: null,
                    },
                ],
            }),
        );

        expect(payload.entries[0]?.period_scores).toEqual([25, 25]);
        expect(
            payload.entries[1] !== undefined &&
                'period_scores' in payload.entries[1],
        ).toBe(false);
    });

    it('sends a round result with its round id and no client time', () => {
        const payload = buildNewResultPayload(
            draft({ roundId: 7, clientCreatedAt: null }),
        );

        expect(payload.round_id).toBe(7);
        expect(payload.client_created_at).toBeNull();
    });

    it('sends null remarks for blank remarks', () => {
        expect(
            buildNewResultPayload(draft({ remarks: '  ' })).remarks,
        ).toBeNull();
    });

    it.each([
        ['an empty entry list', { entries: [] }, 'entries'],
        ['a bad client uuid', { clientUuid: 'abc' }, 'client_uuid'],
        ['a round id of zero', { roundId: 0 }, 'round_id'],
        ['four expected photos', { photosExpected: 4 }, 'photos_expected'],
        ['a negative photo count', { photosExpected: -1 }, 'photos_expected'],
        [
            'a fractional photo count',
            { photosExpected: 1.5 },
            'photos_expected',
        ],
        [
            'remarks over 2000 characters',
            { remarks: 'x'.repeat(2001) },
            'remarks',
        ],
        [
            'an invalid client time',
            { clientCreatedAt: new Date('nope') },
            'client_created_at',
        ],
        [
            'a rank of zero',
            {
                entries: [
                    {
                        eventEntryId: 11,
                        status: 'competing',
                        rank: 0,
                        rawScore: null,
                    },
                ],
            },
            'entries.0.rank',
        ],
        [
            'a fractional rank',
            {
                entries: [
                    {
                        eventEntryId: 11,
                        status: 'competing',
                        rank: 1.5,
                        rawScore: null,
                    },
                ],
            },
            'entries.0.rank',
        ],
        [
            'an entry id of zero',
            {
                entries: [
                    {
                        eventEntryId: 0,
                        status: 'competing',
                        rank: 1,
                        rawScore: null,
                    },
                ],
            },
            'entries.0.event_entry_id',
        ],
        [
            'a bad raw score',
            {
                entries: [
                    {
                        eventEntryId: 11,
                        status: 'competing',
                        rank: 1,
                        rawScore: 'x',
                    },
                ],
            },
            'entries.0.raw_score',
        ],
        [
            'a period score over 999',
            {
                entries: [
                    {
                        eventEntryId: 11,
                        status: 'competing',
                        rank: 1,
                        rawScore: 1,
                        periodScores: [1000],
                    },
                ],
            },
            'entries.0.period_scores.0',
        ],
        [
            'eleven periods',
            {
                entries: [
                    {
                        eventEntryId: 11,
                        status: 'competing',
                        rank: 1,
                        rawScore: 1,
                        periodScores: Array.from({ length: 11 }, () => 1),
                    },
                ],
            },
            'entries.0.period_scores',
        ],
    ] satisfies Array<[string, Partial<NewResultDraft>, string]>)(
        'rejects %s',
        (_label, overrides, field) => {
            expect(
                failure(() => buildNewResultPayload(draft(overrides))).field,
            ).toBe(field);
        },
    );

    it('accepts 2000 characters counted as code points', () => {
        const remarks = '😀'.repeat(2000);

        expect(buildNewResultPayload(draft({ remarks })).remarks).toBe(remarks);
    });

    it('accepts the 500 entry limit and refuses 501', () => {
        const entries = (count: number): NewResultDraft['entries'] =>
            Array.from({ length: count }, (_value, index) => ({
                eventEntryId: index + 1,
                status: 'competing' as const,
                rank: index + 1,
                rawScore: null,
            }));

        expect(
            buildNewResultPayload(draft({ entries: entries(500) })).entries,
        ).toHaveLength(500);
        expect(
            failure(() =>
                buildNewResultPayload(draft({ entries: entries(501) })),
            ).field,
        ).toBe('entries');
    });
});

describe('buildEditResultPayload', () => {
    it('adds the expected version number and has no round id', () => {
        const payload = buildEditResultPayload({
            expectedVersionNumber: 1,
            clientUuid: CLIENT_UUID,
            clientCreatedAt: null,
            entries: [
                {
                    eventEntryId: 11,
                    status: 'competing',
                    rank: 1,
                    rawScore: null,
                },
            ],
            remarks: null,
            photosExpected: 0,
        });

        expect(payload).toEqual({
            expected_version_number: 1,
            client_uuid: CLIENT_UUID,
            client_created_at: null,
            entries: [
                {
                    event_entry_id: 11,
                    status: 'competing',
                    rank: 1,
                    raw_score: null,
                },
            ],
            remarks: null,
            photos_expected: 0,
        });
        expect('round_id' in payload).toBe(false);
    });

    it('requires an expected version of at least 1', () => {
        const error = failure(() =>
            buildEditResultPayload({
                expectedVersionNumber: 0,
                clientUuid: null,
                clientCreatedAt: null,
                entries: [
                    {
                        eventEntryId: 11,
                        status: 'competing',
                        rank: 1,
                        rawScore: null,
                    },
                ],
                remarks: null,
                photosExpected: 0,
            }),
        );

        expect(error.field).toBe('expected_version_number');
    });
});

describe('buildForfeitPayload', () => {
    it('trims the reason', () => {
        expect(
            buildForfeitPayload({ eventEntryId: 13, reason: '  No show ' }),
        ).toEqual({ event_entry_id: 13, reason: 'No show' });
    });

    it.each([
        ['too short', 'ab'],
        ['blank', '   '],
        ['too long', 'x'.repeat(1001)],
    ])('rejects a reason that is %s', (_label, reason) => {
        expect(
            failure(() => buildForfeitPayload({ eventEntryId: 13, reason }))
                .field,
        ).toBe('reason');
    });
});

describe('buildJudgeScoresPayload', () => {
    it('builds the documented body with numeric values', () => {
        expect(
            buildJudgeScoresPayload({
                revision: 1,
                scores: [
                    { eventEntryId: 31, criterionId: 1, value: 27 },
                    { eventEntryId: 31, criterionId: 2, value: '8.5' },
                ],
            }),
        ).toEqual({
            revision: 1,
            scores: [
                { event_entry_id: 31, criterion_id: 1, value: 27 },
                { event_entry_id: 31, criterion_id: 2, value: 8.5 },
            ],
        });
    });

    it.each([
        ['no scores', { revision: 1, scores: [] }, 'scores'],
        [
            'revision zero',
            {
                revision: 0,
                scores: [{ eventEntryId: 1, criterionId: 1, value: 1 }],
            },
            'revision',
        ],
        [
            'a negative value',
            {
                revision: 1,
                scores: [{ eventEntryId: 1, criterionId: 1, value: -1 }],
            },
            'scores.0.value',
        ],
        [
            'four decimals',
            {
                revision: 1,
                scores: [{ eventEntryId: 1, criterionId: 1, value: 1.2345 }],
            },
            'scores.0.value',
        ],
        [
            'a criterion id of zero',
            {
                revision: 1,
                scores: [{ eventEntryId: 1, criterionId: 0, value: 1 }],
            },
            'scores.0.criterion_id',
        ],
    ])('rejects %s', (_label, input, field) => {
        expect(failure(() => buildJudgeScoresPayload(input)).field).toBe(field);
    });
});

describe('login and password builders', () => {
    it('trims the username and handle but never the secrets', () => {
        expect(buildVolunteerLoginPayload(' vic ', ' pass word ')).toEqual({
            username: 'vic',
            password: ' pass word ',
        });
        expect(buildJudgeLoginPayload(' HYS-J03 ', '482913')).toEqual({
            handle: 'HYS-J03',
            pin: '482913',
        });
        expect(buildChangePasswordPayload('old', 'new')).toEqual({
            current_password: 'old',
            password: 'new',
        });
    });

    it.each([['12345'], ['1234567'], ['12345a'], ['']])(
        'refuses the PIN "%s" before it can count as a failed attempt',
        (pin) => {
            expect(
                failure(() => buildJudgeLoginPayload('HYS-J03', pin)).field,
            ).toBe('pin');
        },
    );

    it('refuses empty credentials', () => {
        expect(failure(() => buildVolunteerLoginPayload('  ', 'x')).field).toBe(
            'username',
        );
        expect(failure(() => buildVolunteerLoginPayload('vic', '')).field).toBe(
            'password',
        );
        expect(failure(() => buildChangePasswordPayload('', 'x')).field).toBe(
            'current_password',
        );
        expect(failure(() => buildJudgeLoginPayload('', '123456')).field).toBe(
            'handle',
        );
    });
});
