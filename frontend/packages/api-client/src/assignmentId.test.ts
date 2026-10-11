import { describe, expect, it } from 'vite-plus/test';
import { createApiClient, type ApiClient } from './client';
import { ResponseShapeError } from './errors';
import { guardedJudgeLoginResponseSchema } from './schemas/auth';
import {
    judgeAssignmentsSchema,
    judgeLockResultSchema,
    judgeMyScoresSchema,
    judgeRoundSchema,
    judgeScoresSavedSchema,
} from './schemas/judge';
import { createMemoryTokenProvider } from './token';
import { createFakeFetch, jsonResponse } from './testing/fakeFetch';
import {
    TOKEN,
    judgeAssignmentsJson,
    judgeLockJson,
    judgeLoginJson,
    judgeMyScoresJson,
    judgeRoundJson,
    judgeScoresSavedJson,
} from './testing/fixtures';

function clientFor(body: unknown): ApiClient {
    const fake = createFakeFetch(() => jsonResponse(body));

    return createApiClient({
        tokens: createMemoryTokenProvider(TOKEN),
        fetch: fake.fetch,
    });
}

async function failureOf(run: Promise<unknown>): Promise<unknown> {
    try {
        await run;
    } catch (error) {
        return error;
    }

    throw new Error('Expected the call to fail.');
}

const payload = {
    revision: 1,
    scores: [{ event_entry_id: 31, criterion_id: 1, value: 9 }],
};

describe('assignment_id at the two paths that carry it', () => {
    it('is read from the login response as judge.assignment_id', async () => {
        const login = await clientFor(judgeLoginJson()).auth.loginJudge({
            handle: 'HYS-J03',
            pin: '482913',
        });

        expect(login.judge).toEqual({
            handle: 'HYS-J03',
            name: 'Judge Reyes',
            assignment_id: 12,
        });
    });

    it('is read from the assignments as a top-level field', async () => {
        const assignments = await clientFor(
            judgeAssignmentsJson(),
        ).judge.assignments();

        expect(assignments.assignment_id).toBe(12);
        expect(assignments.event.id).toBe(42);
    });

    it('is required on both', async () => {
        const { assignment_id: _top, ...assignments } = judgeAssignmentsJson();
        const login = judgeLoginJson({
            judge: { handle: 'HYS-J03', name: 'Judge Reyes' },
        });

        expect(
            await failureOf(clientFor(assignments).judge.assignments()),
        ).toBeInstanceOf(ResponseShapeError);
        expect(
            await failureOf(
                clientFor(login).auth.loginJudge({
                    handle: 'HYS-J03',
                    pin: '482913',
                }),
            ),
        ).toBeInstanceOf(ResponseShapeError);
    });

    it('must be a positive integer', () => {
        expect(
            judgeAssignmentsSchema.safeParse(
                judgeAssignmentsJson({ assignment_id: 0 }),
            ).success,
        ).toBe(false);
        expect(
            judgeAssignmentsSchema.safeParse(
                judgeAssignmentsJson({ assignment_id: '12' }),
            ).success,
        ).toBe(false);
    });
});

describe('assignment_id anywhere else is a leak', () => {
    it.each([
        ['the round', judgeRoundSchema, judgeRoundJson({ assignment_id: 12 })],
        [
            'an entry of the round',
            judgeRoundSchema,
            judgeRoundJson({
                entries: [
                    {
                        id: 31,
                        department_code: 'BC',
                        department_name: 'Business College',
                        order: 1,
                        assignment_id: 12,
                    },
                ],
            }),
        ],
        [
            'the own scores',
            judgeMyScoresSchema,
            judgeMyScoresJson({ assignment_id: 12 }),
        ],
        [
            'a score of the own scores',
            judgeMyScoresSchema,
            judgeMyScoresJson({
                scores: [
                    {
                        event_entry_id: 31,
                        criterion_id: 1,
                        value: 9,
                        assignment_id: 12,
                    },
                ],
            }),
        ],
        [
            'the saved scores',
            judgeScoresSavedSchema,
            judgeScoresSavedJson({ assignment_id: 12 }),
        ],
        [
            'the lock',
            judgeLockResultSchema,
            judgeLockJson({ assignment_id: 12 }),
        ],
        [
            'a round summary of the assignments',
            judgeAssignmentsSchema,
            judgeAssignmentsJson({
                rounds: [
                    {
                        id: 7,
                        name: 'Final',
                        sequence: 1,
                        locked: false,
                        assignment_id: 12,
                    },
                ],
            }),
        ],
        [
            'the event of the assignments',
            judgeAssignmentsSchema,
            judgeAssignmentsJson({
                event: { id: 42, name: 'Talent Show', assignment_id: 12 },
            }),
        ],
        [
            'the top level of the login response',
            guardedJudgeLoginResponseSchema,
            judgeLoginJson({ assignment_id: 12 }),
        ],
    ])('rejects assignment_id on %s', (_label, schema, wire) => {
        const result = schema.safeParse(wire);

        expect(result.success).toBe(false);

        if (!result.success) {
            expect(result.error.issues[0]?.message).toContain('assignment_id');
        }
    });

    it('rejects it through the client on each judge read and write', async () => {
        const reads: Array<[unknown, (client: ApiClient) => Promise<unknown>]> =
            [
                [
                    judgeRoundJson({ assignment_id: 12 }),
                    (client) => client.judge.round(7),
                ],
                [
                    judgeMyScoresJson({ assignment_id: 12 }),
                    (client) => client.judge.myScores(7),
                ],
                [
                    judgeScoresSavedJson({ assignment_id: 12 }),
                    (client) => client.judge.saveScores(7, payload),
                ],
                [
                    judgeLockJson({ assignment_id: 12 }),
                    (client) => client.judge.lockRound(7),
                ],
            ];

        for (const [body, call] of reads) {
            const error = await failureOf(call(clientFor(body)));

            expect(error).toBeInstanceOf(ResponseShapeError);
        }
    });

    it('keeps the other login-response paths guarded as before', () => {
        expect(
            guardedJudgeLoginResponseSchema.safeParse(
                judgeLoginJson({
                    judge: {
                        handle: 'HYS-J03',
                        name: 'Judge Reyes',
                        assignment_id: 12,
                        pin: '482913',
                    },
                }),
            ).success,
        ).toBe(false);
        expect(
            guardedJudgeLoginResponseSchema.safeParse(
                judgeLoginJson({ rank: 1 }),
            ).success,
        ).toBe(false);
        expect(
            guardedJudgeLoginResponseSchema.safeParse(judgeLoginJson()).success,
        ).toBe(true);
    });
});
