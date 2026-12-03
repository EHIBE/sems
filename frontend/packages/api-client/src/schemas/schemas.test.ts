import { describe, expect, it } from 'vite-plus/test';
import {
    FORBIDDEN_JUDGE_KEYS,
    findForbiddenJudgeKey,
    judgeAssignmentsSchema,
    judgeLockResultSchema,
    judgeMyScoresSchema,
    judgeScoresSavedSchema,
    judgeRoundSchema,
} from './judge';
import { apiTimestampSchema, decimalSchema } from './common';
import {
    volunteerEventSchema,
    resultVersionSchema,
    assignmentListSchema,
    resultHistoryPageSchema,
} from './volunteer';
import { profileSchema, volunteerLoginResponseSchema } from './auth';
import { publicStandingsSchema } from './public';
import {
    assignmentJson,
    historyJson,
    judgeAssignmentsJson,
    judgeLockJson,
    judgeScoresSavedJson,
    judgeMyScoresJson,
    judgeRoundJson,
    profileJson,
    publicStandingsJson,
    resultVersionJson,
    volunteerEventJson,
    volunteerLoginJson,
} from '../testing/fixtures';

describe('timestamps and decimals', () => {
    it('parses a timestamp into a Date', () => {
        const parsed = apiTimestampSchema.parse('2026-12-14T14:02:14+08:00');

        expect(parsed).toBeInstanceOf(Date);
        expect(parsed.toISOString()).toBe('2026-12-14T06:02:14.000Z');
    });

    it('rejects text that is not a timestamp', () => {
        expect(apiTimestampSchema.safeParse('yesterday').success).toBe(false);
        expect(apiTimestampSchema.safeParse(1700000000).success).toBe(false);
    });

    it('accepts numbers and decimal strings and yields a number', () => {
        expect(decimalSchema.parse(71.5)).toBe(71.5);
        expect(decimalSchema.parse('71.500')).toBe(71.5);
        expect(decimalSchema.safeParse('abc').success).toBe(false);
        expect(decimalSchema.safeParse(Number.NaN).success).toBe(false);
    });
});

describe('response schemas strip unknown keys', () => {
    it('strips an unknown key from a result version', () => {
        const parsed = resultVersionSchema.parse(
            resultVersionJson({ created_by: 17, client_uuid: 'secret' }),
        );

        expect('created_by' in parsed).toBe(false);
        expect('client_uuid' in parsed).toBe(false);
    });

    it('strips an unknown key from nested objects', () => {
        const wire = volunteerEventJson();
        const entries = wire['entries'];

        if (!Array.isArray(entries)) {
            throw new Error('fixture');
        }

        entries.push({
            id: 14,
            team_code: 'SHS',
            team_name: 'Senior High',
            squad_name: 'Hawks',
            label: null,
            volunteer: 'Dan',
        });

        const parsed = volunteerEventSchema.parse(wire);
        const last = parsed.entries.at(-1);

        expect(last).toBeDefined();
        expect(last !== undefined && 'volunteer' in last).toBe(false);
    });

    it('strips the unknown keys of the login response', () => {
        const parsed = volunteerLoginResponseSchema.parse(
            volunteerLoginJson({ password_hash: 'x' }),
        );

        expect('password_hash' in parsed).toBe(false);
    });
});

describe('response schemas reject missing or wrong keys', () => {
    it.each([
        ['id', { id: undefined }],
        ['state', { state: 'weird' }],
        ['entries', { entries: 'none' }],
        ['submitted_at', { submitted_at: 'later' }],
        ['photos_pending', { photos_pending: 'yes' }],
        ['version_number', { version_number: 0 }],
    ])('a result version with a bad %s', (_label, overrides) => {
        const wire = { ...resultVersionJson(), ...overrides };

        expect(resultVersionSchema.safeParse(wire).success).toBe(false);
    });

    it('a result version that lacks a key', () => {
        const { remarks: _remarks, ...rest } = resultVersionJson();

        expect(resultVersionSchema.safeParse(rest).success).toBe(false);
    });

    it('a profile without abilities', () => {
        const { abilities: _abilities, ...rest } = profileJson();

        expect(profileSchema.safeParse(rest).success).toBe(false);
    });

    it('a public snapshot without a version', () => {
        const { version: _version, ...rest } = publicStandingsJson();

        expect(publicStandingsSchema.safeParse(rest).success).toBe(false);
    });
});

describe('shapes that the API sends', () => {
    it('unwraps the assignment collection', () => {
        const parsed = assignmentListSchema.parse({
            data: [
                assignmentJson(),
                assignmentJson({ id: 43, next_starts_at: null }),
            ],
        });

        expect(parsed).toHaveLength(2);
        expect(parsed[0]?.next_starts_at).toBeInstanceOf(Date);
        expect(parsed[1]?.next_starts_at).toBeNull();
    });

    it('unwraps the history envelope and reads the paging meta', () => {
        const parsed = resultHistoryPageSchema.parse(
            historyJson([resultVersionJson()], 'cursor-1'),
        );

        expect(parsed.items).toHaveLength(1);
        expect(parsed.nextCursor).toBe('cursor-1');
        expect(parsed.latest).toBeInstanceOf(Date);
    });

    it('reads raw scores as numbers and keeps null', () => {
        const parsed = resultVersionSchema.parse(resultVersionJson());

        expect(parsed.entries.map((entry) => entry.raw_score)).toEqual([
            78,
            71.5,
            null,
        ]);
    });

    it('reads the points table as numbers', () => {
        const parsed = volunteerEventSchema.parse(volunteerEventJson());

        expect(parsed.points_table).toEqual([
            { rank: 1, points: 10 },
            { rank: 2, points: 7.5 },
        ]);
    });
});

describe('the judge schemas', () => {
    it('reads the round with its scale and lock', () => {
        const parsed = judgeRoundSchema.parse(judgeRoundJson());

        expect(parsed.scale).toEqual({ min: 0, max: 10, step: 0.5 });
        expect(parsed.lock).toEqual({ locked: false, locked_at: null });
        expect(parsed.criteria.map((criterion) => criterion.weight)).toEqual([
            30, 40, 30,
        ]);
    });

    it('keeps the maximum of a criterion scored out of its weight and leaves it out otherwise', () => {
        const parsed = judgeRoundSchema.parse(
            judgeRoundJson({
                criteria: [
                    { id: 1, name: 'Technique', weight: 40, maximum: 40 },
                    {
                        id: 2,
                        name: 'Stage presence',
                        weight: 60,
                        maximum: '60.000',
                    },
                ],
                scale: { min: 0, max: 100, step: 0.5 },
            }),
        );

        expect(parsed.criteria.map((criterion) => criterion.maximum)).toEqual([
            40, 60,
        ]);
        expect(
            judgeRoundSchema
                .parse(judgeRoundJson())
                .criteria.map((criterion) => criterion.maximum),
        ).toEqual([undefined, undefined, undefined]);
    });

    it('reads decimals sent as strings', () => {
        const parsed = judgeRoundSchema.parse(
            judgeRoundJson({
                scale: { min: '0.000', max: '10.000', step: '0.500' },
            }),
        );

        expect(parsed.scale).toEqual({ min: 0, max: 10, step: 0.5 });
    });

    it('reads the own scores', () => {
        const parsed = judgeMyScoresSchema.parse(judgeMyScoresJson());

        expect(parsed.revision).toBe(1);
        expect(parsed.locked).toBe(false);
        expect(parsed.scores).toHaveLength(2);
    });

    it('strips unknown but harmless keys', () => {
        const parsed = judgeRoundSchema.parse(
            judgeRoundJson({ colour: 'blue' }),
        );

        expect('colour' in parsed).toBe(false);
    });

    it.each([
        ['rank on the round', judgeRoundSchema, judgeRoundJson({ rank: 1 })],
        [
            'a total on the round',
            judgeRoundSchema,
            judgeRoundJson({ total: 86.5 }),
        ],
        [
            'a weighted total on an entry',
            judgeRoundSchema,
            judgeRoundJson({
                entries: [
                    {
                        id: 31,
                        team_code: 'BC',
                        team_name: 'Business College',
                        order: 1,
                        weighted_total: 80,
                    },
                ],
            }),
        ],
        [
            'other judges on the own scores',
            judgeMyScoresSchema,
            judgeMyScoresJson({ judges: [{ handle: 'HYS-J01' }] }),
        ],
        [
            'a judge id inside a score',
            judgeMyScoresSchema,
            judgeMyScoresJson({
                scores: [
                    {
                        event_entry_id: 31,
                        criterion_id: 1,
                        value: 9,
                        judge_id: 4,
                    },
                ],
            }),
        ],
        [
            'progress on the assignments',
            judgeAssignmentsSchema,
            judgeAssignmentsJson({ progress: '3 of 5 judges locked' }),
        ],
        [
            'a verification state on a round summary',
            judgeAssignmentsSchema,
            judgeAssignmentsJson({
                rounds: [
                    {
                        id: 7,
                        name: 'Final',
                        sequence: 1,
                        locked: false,
                        verification_state: 'approved',
                    },
                ],
            }),
        ],
    ])('rejects %s', (_label, schema, wire) => {
        const result = schema.safeParse(wire);

        expect(result.success).toBe(false);
    });

    it('names the offending path and no value', () => {
        const result = judgeRoundSchema.safeParse(
            judgeRoundJson({
                entries: [
                    {
                        id: 31,
                        team_code: 'BC',
                        team_name: 'B',
                        order: 1,
                        rank: 99,
                    },
                ],
            }),
        );

        expect(result.success).toBe(false);

        if (!result.success) {
            const message = result.error.issues
                .map((issue) => issue.message)
                .join(' ');

            expect(message).toContain('entries[0].rank');
            expect(message).not.toContain('99');
        }
    });

    it.each([...FORBIDDEN_JUDGE_KEYS])(
        'rejects a round that carries the key "%s"',
        (key) => {
            const result = judgeRoundSchema.safeParse(
                judgeRoundJson({ [key]: 1 }),
            );

            expect(result.success).toBe(false);

            if (!result.success) {
                expect(result.error.issues[0]?.message).toContain(key);
            }
        },
    );

    it('reads the assignments with the sequence and lock state of each round', () => {
        const parsed = judgeAssignmentsSchema.parse(judgeAssignmentsJson());

        expect(parsed.event).toEqual({ id: 42, name: 'Talent Show' });
        expect(parsed.rounds).toEqual([
            { id: 7, name: 'Semi-final', sequence: 1, locked: true },
            { id: 8, name: 'Final', sequence: 2, locked: false },
        ]);
    });

    it('rejects a round summary without its sequence or lock state', () => {
        expect(
            judgeAssignmentsSchema.safeParse(
                judgeAssignmentsJson({ rounds: [{ id: 7, name: 'Final' }] }),
            ).success,
        ).toBe(false);
    });

    it('reads the saved scores in the shape of the own scores', () => {
        const parsed = judgeScoresSavedSchema.parse(judgeScoresSavedJson());

        expect(parsed).toEqual(judgeMyScoresSchema.parse(judgeMyScoresJson()));
    });

    it('reads the lock with its time as a Date', () => {
        const parsed = judgeLockResultSchema.parse(judgeLockJson());

        expect(parsed.locked).toBe(true);
        expect(parsed.revision).toBe(1);
        expect(parsed.locked_at.toISOString()).toBe('2026-12-14T06:00:00.000Z');
    });

    it.each([
        ['a revision of zero', judgeLockJson({ revision: 0 })],
        ['a missing lock time', judgeLockJson({ locked_at: null })],
        [
            'a lock time that is not a timestamp',
            judgeLockJson({ locked_at: 'now' }),
        ],
    ])('rejects a lock with %s', (_label, wire) => {
        expect(judgeLockResultSchema.safeParse(wire).success).toBe(false);
    });

    it('rejects own scores with a revision of zero or without the lock flag', () => {
        expect(
            judgeMyScoresSchema.safeParse(judgeMyScoresJson({ revision: 0 }))
                .success,
        ).toBe(false);
        expect(
            judgeMyScoresSchema.safeParse(
                judgeMyScoresJson({ locked: undefined }),
            ).success,
        ).toBe(false);
    });

    it('finds forbidden keys at any depth and in arrays', () => {
        expect(
            findForbiddenJudgeKey({ a: { b: [{ c: 1 }, { total: 2 }] } }),
        ).toBe('a.b[1].total');
        expect(findForbiddenJudgeKey({ a: 1, b: [1, 2, { c: 3 }] })).toBeNull();
        expect(findForbiddenJudgeKey('rank')).toBeNull();
        expect(findForbiddenJudgeKey(null)).toBeNull();
    });

    it('ignores nesting beyond the scan depth rather than recursing forever', () => {
        let deep: Record<string, unknown> = { rank: 1 };

        for (let level = 0; level < 20; level += 1) {
            deep = { next: deep };
        }

        expect(findForbiddenJudgeKey(deep)).toBeNull();
    });

    it('lists the keys the docs forbid', () => {
        for (const key of ['rank', 'total', 'judge_id', 'progress', 'judges']) {
            expect(FORBIDDEN_JUDGE_KEYS.has(key)).toBe(true);
        }
    });
});

describe('the Submissions additions', () => {
    it('reads the rehearsal flag and the rounds of a volunteer event', () => {
        const parsed = volunteerEventSchema.parse(
            volunteerEventJson({ rehearsal: true }),
        );

        expect(parsed.rehearsal).toBe(true);
        expect(parsed.rounds).toEqual([
            {
                id: 5,
                name: 'Group stage',
                sequence: 1,
                kind: 'informational',
                format: 'ranked',
                starts_at: null,
                ends_at: null,
                day: null,
                venue: null,
                is_deciding_match: false,
                sides: [],
            },
            {
                id: 6,
                name: 'Final',
                sequence: 2,
                kind: 'judged',
                format: 'ranked',
                starts_at: null,
                ends_at: null,
                day: null,
                venue: null,
                is_deciding_match: false,
                sides: [],
            },
        ]);
    });

    it('accepts an event without rounds', () => {
        expect(
            volunteerEventSchema.parse(volunteerEventJson({ rounds: [] }))
                .rounds,
        ).toEqual([]);
    });

    it.each([
        ['no rehearsal flag', { rehearsal: undefined }],
        ['no rounds list', { rounds: undefined }],
        [
            'an unknown round kind',
            { rounds: [{ id: 5, name: 'X', sequence: 1, kind: 'odd' }] },
        ],
        [
            'a round without a sequence',
            { rounds: [{ id: 5, name: 'X', kind: 'judged' }] },
        ],
    ])('rejects a volunteer event with %s', (_label, overrides) => {
        expect(
            volunteerEventSchema.safeParse(volunteerEventJson(overrides))
                .success,
        ).toBe(false);
    });

    it('reads the rehearsal flag of an assignment', () => {
        const parsed = assignmentListSchema.parse({
            data: [assignmentJson({ rehearsal: true })],
        });

        expect(parsed[0]?.rehearsal).toBe(true);
    });

    it('rejects an assignment without the rehearsal flag', () => {
        expect(
            assignmentListSchema.safeParse({
                data: [assignmentJson({ rehearsal: undefined })],
            }).success,
        ).toBe(false);
    });
});

describe('the public snapshot', () => {
    it('reads the documented snapshot', () => {
        const parsed = publicStandingsSchema.parse(publicStandingsJson());

        expect(parsed.version).toBe(17);
        expect(parsed.generated_at).toBeInstanceOf(Date);
        expect(parsed.standings[0]?.team.colors.outline).toBeNull();
        expect(parsed.standings[0]?.points).toBe(27);
        expect(parsed.recent[0]?.released_at).toBeInstanceOf(Date);
    });
});

describe('per-round assignments (SEMS-67)', () => {
    const matchRoundJson = {
        id: 9,
        name: 'Round 1',
        sequence: 1,
        format: 'match',
        is_primary: true,
        starts_at: '2026-12-14T15:00:00+08:00',
        ends_at: '2026-12-14T16:00:00+08:00',
        day: '1.0',
        venue: 'Gym',
        sides: [
            { side: 1, entry_id: 11, team_code: 'BC', label: 'BC' },
            {
                side: 2,
                entry_id: null,
                team_code: null,
                label: 'Winner of Round 1',
            },
        ],
    };

    it('reads the whole-event flag, the day span and the assigned rounds', () => {
        const [parsed] = assignmentListSchema.parse({
            data: [
                assignmentJson({
                    whole_event: false,
                    days: 'Day 1 to Day 5',
                    rounds: [matchRoundJson],
                }),
            ],
        });

        expect(parsed?.whole_event).toBe(false);
        expect(parsed?.days).toBe('Day 1 to Day 5');
        expect(parsed?.rounds[0]?.format).toBe('match');
        expect(parsed?.rounds[0]?.starts_at).toBeInstanceOf(Date);
        expect(parsed?.rounds[0]?.sides[1]?.label).toBe('Winner of Round 1');
    });

    it('fills safe defaults for an assignment from before the change', () => {
        const [parsed] = assignmentListSchema.parse({
            data: [assignmentJson()],
        });

        expect(parsed).toMatchObject({
            whole_event: true,
            days: null,
            rounds: [],
        });
        expect(
            assignmentListSchema.parse({
                data: [
                    assignmentJson({
                        rounds: [{ id: 9, name: 'Round 1', sequence: 1 }],
                    }),
                ],
            })[0]?.rounds[0],
        ).toMatchObject({ format: 'ranked', is_primary: false, sides: [] });
    });

    it('reads match rounds of an event and the whole-event flag', () => {
        const parsed = volunteerEventSchema.parse(
            volunteerEventJson({
                whole_event: false,
                rounds: [
                    {
                        id: 9,
                        name: 'Round 1',
                        sequence: 1,
                        kind: 'informational',
                        format: 'match',
                        starts_at: null,
                        ends_at: null,
                        day: null,
                        venue: 'Gym',
                        sides: [
                            { side: 1, entry_id: 11, label: 'BC' },
                            { side: 2, entry_id: 12, label: 'CEAT' },
                        ],
                    },
                ],
            }),
        );

        expect(parsed.whole_event).toBe(false);
        expect(parsed.rounds[0]?.sides[0]).toEqual({
            side: 1,
            entry_id: 11,
            team_code: null,
            label: 'BC',
        });
        expect(
            volunteerEventSchema.parse(volunteerEventJson()).whole_event,
        ).toBe(true);
    });

    it('rejects an unknown round format', () => {
        expect(
            assignmentListSchema.safeParse({
                data: [
                    assignmentJson({
                        rounds: [{ ...matchRoundJson, format: 'knockout' }],
                    }),
                ],
            }).success,
        ).toBe(false);
    });
});

describe('period scores (SEMS-78)', () => {
    const sets = {
        label: 'Set',
        count: 3,
        final_count: 5,
        extra_label: 'Golden set',
        winner_rule: 'most_periods_won',
    };

    it('reads the period settings, the deciding match and the period scores', () => {
        const event = volunteerEventSchema.parse(
            volunteerEventJson({
                periods: sets,
                rounds: [
                    {
                        id: 9,
                        name: 'Final',
                        sequence: 1,
                        kind: 'informational',
                        format: 'match',
                        is_deciding_match: true,
                    },
                ],
            }),
        );
        const version = resultVersionSchema.parse(
            resultVersionJson({
                entries: [
                    {
                        event_entry_id: 11,
                        status: 'competing',
                        rank: 1,
                        raw_score: 2,
                        period_scores: [25, 22, 15],
                    },
                ],
            }),
        );

        expect(event.periods).toEqual(sets);
        expect(event.rounds[0]?.is_deciding_match).toBe(true);
        expect(version.entries[0]?.period_scores).toEqual([25, 22, 15]);
    });

    it('fills safe defaults for a cached copy from before the change', () => {
        const { periods: _periods, ...event } = volunteerEventJson({
            rounds: [{ id: 5, name: 'X', sequence: 1, kind: 'judged' }],
        });
        const parsed = volunteerEventSchema.parse(event);
        const version = resultVersionSchema.parse(
            resultVersionJson({
                entries: [
                    {
                        event_entry_id: 11,
                        status: 'competing',
                        rank: 1,
                        raw_score: 2,
                    },
                ],
            }),
        );

        expect(parsed.periods).toBeNull();
        expect(parsed.rounds[0]?.is_deciding_match).toBe(false);
        expect(version.entries[0]?.period_scores).toBeNull();
    });

    it.each([
        ['an unknown winner rule', { ...sets, winner_rule: 'fastest' }],
        ['a count of zero', { ...sets, count: 0 }],
        ['a long label', { ...sets, label: 'x'.repeat(21) }],
    ])('rejects period settings with %s', (_label, periods) => {
        expect(
            volunteerEventSchema.safeParse(volunteerEventJson({ periods }))
                .success,
        ).toBe(false);
    });
});

describe('a profile without a team (SEMS-67)', () => {
    it('reads a profile with no team and drops the team an older server still sends', () => {
        const current = profileSchema.parse(profileJson());
        const older = profileSchema.parse(
            profileJson({
                team: {
                    id: 3,
                    code: 'BC',
                    name: 'Business College',
                    squad_name: 'Red Lions',
                },
            }),
        );

        expect(current).not.toHaveProperty('team');
        expect(older).not.toHaveProperty('team');
        expect(older.username).toBe('vic');
    });
});
