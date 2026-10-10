import {
    NetworkError,
    PayloadBuildError,
    ProblemError,
    RequestAbortedError,
    ResponseShapeError,
    type CallOptions,
    type JudgeLockResult,
    type JudgeScoresPayload,
    type JudgeScoresSaved,
} from '@trackbase/api-client';
import type { OutboxItem, SendContext } from '@trackbase/offline-queue';
import { describe, expect, it } from 'vite-plus/test';
import type { ScoringApi } from '../../api/gateway';
import {
    createJudgeTransport,
    failureCategoryOf,
    ROUND_LOCKED_REASON,
    sendResultForFailure,
} from './transport';

function problem(
    status: number,
    extras: Partial<ConstructorParameters<typeof ProblemError>[0]> = {},
): ProblemError {
    return new ProblemError({
        type: `https://uss.example/problems/x-${status}`,
        title: 'x',
        status,
        detail: 'ignored',
        endpoint: 'test',
        ...extras,
    });
}

function item(overrides: Partial<OutboxItem> = {}): OutboxItem {
    return {
        seq: 1,
        uuid: '0f8fad5b-d9cb-469f-a165-70867728950e',
        owner: 'judge:42:hys-j03',
        kind: 'judge_scores',
        eventId: 42,
        payload: {
            round_id: 7,
            revision: 2,
            display: { round: 'Talent Show' },
            scores: [
                {
                    event_entry_id: 31,
                    criterion_id: 1,
                    value_thousandths: 9000,
                },
                {
                    event_entry_id: 31,
                    criterion_id: 2,
                    value_thousandths: 8285,
                },
            ],
        },
        blobRef: null,
        dependsOn: null,
        coalesceKey: null,
        state: 'queued',
        attempts: 0,
        lastError: null,
        lastErrorDetails: null,
        nextAttemptAt: null,
        response: null,
        createdAt: 1,
        updatedAt: 1,
        sentAt: null,
        ...overrides,
    };
}

const context: SendContext = {
    parent: null,
    signal: new AbortController().signal,
};

interface Spy {
    api: ScoringApi;
    saved: Array<{
        roundId: number;
        payload: JudgeScoresPayload;
        options: CallOptions | undefined;
    }>;
    locked: Array<{ roundId: number; options: CallOptions | undefined }>;
}

function spy(failure: unknown = null): Spy {
    const saved: Spy['saved'] = [];
    const locked: Spy['locked'] = [];
    const savedBody: JudgeScoresSaved = {
        scores: [],
        revision: 2,
        locked: false,
    };
    const lockBody: JudgeLockResult = {
        locked: true,
        revision: 2,
        locked_at: new Date('2026-12-14T06:00:00Z'),
    };

    return {
        saved,
        locked,
        api: {
            saveScores: async (roundId, payload, options) => {
                saved.push({ roundId, payload, options });

                if (failure !== null) {
                    throw failure;
                }

                return savedBody;
            },
            lockRound: async (roundId, options) => {
                locked.push({ roundId, options });

                if (failure !== null) {
                    throw failure;
                }

                return lockBody;
            },
        },
    };
}

describe('sending scores', () => {
    it('puts the scores of the revision with exact numbers, without an idempotency key', async () => {
        const probe = spy();
        const result = await createJudgeTransport(probe.api).send(
            item(),
            null,
            context,
        );

        expect(result).toEqual({
            outcome: 'sent',
            response: { revision: 2, locked: false, saved: 0 },
        });
        expect(probe.saved).toHaveLength(1);
        expect(probe.saved[0]?.roundId).toBe(7);
        expect(probe.saved[0]?.payload).toEqual({
            revision: 2,
            scores: [
                { event_entry_id: 31, criterion_id: 1, value: 9 },
                { event_entry_id: 31, criterion_id: 2, value: 8.285 },
            ],
        });
        expect(probe.saved[0]?.options?.idempotencyKey).toBeUndefined();
        expect(probe.saved[0]?.options?.signal).toBe(context.signal);
    });

    it('needs a fix when the saved batch cannot be read, without calling the server', async () => {
        const probe = spy();
        const result = await createJudgeTransport(probe.api).send(
            item({ payload: { round_id: 7, scores: 'nope' } }),
            null,
            context,
        );

        expect(result.outcome).toBe('needs_fix');
        expect(probe.saved).toHaveLength(0);
    });
});

describe('sending a lock', () => {
    it('posts the lock for the round and reports the revision it locked', async () => {
        const probe = spy();
        const result = await createJudgeTransport(probe.api).send(
            item({
                kind: 'judge_lock',
                payload: {
                    round_id: 7,
                    revision: 2,
                    display: { round: 'Talent Show' },
                },
            }),
            null,
            context,
        );

        expect(result).toEqual({
            outcome: 'sent',
            response: {
                locked: true,
                revision: 2,
                locked_at: '2026-12-14T14:00:00+08:00',
            },
        });
        expect(probe.locked).toEqual([
            { roundId: 7, options: { signal: context.signal } },
        ]);
    });

    it('does not send anything that belongs to the other app', async () => {
        const probe = spy();

        for (const kind of [
            'result',
            'attachment',
            'forfeit',
            'forfeit_attachment',
        ] as const) {
            const result = await createJudgeTransport(probe.api).send(
                item({ kind }),
                null,
                context,
            );

            expect(result).toMatchObject({ outcome: 'needs_fix' });
        }

        expect(probe.saved).toHaveLength(0);
        expect(probe.locked).toHaveLength(0);
    });
});

describe('what a failure means for the queue', () => {
    it('pauses on 401 and keeps the item', () => {
        expect(sendResultForFailure(problem(401))).toEqual({
            outcome: 'unauthenticated',
        });
    });

    it('stops on 409 round-locked with the revision that is locked, and says why', () => {
        const result = sendResultForFailure(
            problem(409, {
                type: 'https://uss.example/problems/round-locked',
                extensions: { revision: 1 },
            }),
        );

        expect(result).toMatchObject({
            outcome: 'needs_fix',
            reason: ROUND_LOCKED_REASON,
            details: { category: 'round-locked', status: 409, revision: 1 },
        });
    });

    it('stops on 422 with the server reason and the fields', () => {
        const result = sendResultForFailure(
            problem(422, {
                errors: {
                    'scores.0.value': [
                        'The value must be a multiple of 0.5 counted from 0.',
                    ],
                },
            }),
        );

        expect(result).toMatchObject({
            outcome: 'needs_fix',
            reason: 'The value must be a multiple of 0.5 counted from 0.',
            details: {
                category: 'validation',
                errors: {
                    'scores.0.value': [
                        'The value must be a multiple of 0.5 counted from 0.',
                    ],
                },
            },
        });
    });

    it('stops on 403 and 404 and names the category', () => {
        expect(sendResultForFailure(problem(403))).toMatchObject({
            outcome: 'needs_fix',
            details: { category: 'forbidden' },
        });
        expect(sendResultForFailure(problem(404))).toMatchObject({
            outcome: 'needs_fix',
            details: { category: 'not-found' },
        });
    });

    it('retries on 429 and 5xx, keeping the wait the server asked for', () => {
        expect(
            sendResultForFailure(problem(429, { retryAfterSeconds: 90 })),
        ).toMatchObject({
            outcome: 'retry',
            retryAfterSeconds: 90,
        });
        expect(sendResultForFailure(problem(503))).toMatchObject({
            outcome: 'retry',
        });
        expect(sendResultForFailure(problem(500))).toMatchObject({
            outcome: 'retry',
        });
    });

    it('retries when there is no connection, the request was cancelled or the answer is not understood', () => {
        expect(
            sendResultForFailure(new NetworkError('network', 'x')),
        ).toMatchObject({
            outcome: 'retry',
        });
        expect(
            sendResultForFailure(new NetworkError('timeout', 'x')),
        ).toMatchObject({
            outcome: 'retry',
        });
        expect(
            sendResultForFailure(new RequestAbortedError('x')),
        ).toMatchObject({
            outcome: 'retry',
        });
        expect(
            sendResultForFailure(
                new ResponseShapeError({
                    reason: 'shape',
                    endpoint: 'x',
                    status: 200,
                }),
            ),
        ).toMatchObject({ outcome: 'retry' });
        expect(sendResultForFailure(new Error('boom'))).toMatchObject({
            outcome: 'retry',
        });
    });

    it('needs a fix when the payload itself is wrong', () => {
        expect(
            sendResultForFailure(
                new PayloadBuildError('value', 'too many decimals'),
            ),
        ).toMatchObject({
            outcome: 'needs_fix',
            details: { category: 'invalid' },
        });
    });

    it('turns every thrown failure into a result instead of throwing', async () => {
        const failures = [
            problem(401),
            problem(409),
            problem(422),
            problem(500),
            new Error('x'),
        ];

        for (const failure of failures) {
            const result = await createJudgeTransport(spy(failure).api).send(
                item(),
                null,
                context,
            );

            expect(['unauthenticated', 'needs_fix', 'retry']).toContain(
                result.outcome,
            );
        }
    });

    it('reads the category back from the stored details', () => {
        expect(failureCategoryOf({ category: 'round-locked' })).toBe(
            'round-locked',
        );
        expect(failureCategoryOf({ category: 'weird' })).toBe('other');
        expect(failureCategoryOf(null)).toBeNull();
        expect(failureCategoryOf([1])).toBeNull();
    });
});
