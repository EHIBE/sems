import { describe, expect, it } from 'vite-plus/test';
import { buildJudgeScoresPayload, buildNewResultPayload } from './builders';
import { createApiClient, type ApiClient } from './client';
import {
    PayloadBuildError,
    ResponseShapeError,
    fieldErrorsOf,
    isRateLimited,
    isRetryable,
    isRoundLocked,
    isUnauthenticated,
    isValidationFailed,
    retryAfterSecondsOf,
    roundLockedRevision,
} from './errors';
import { isUuidV4 } from './idempotency';
import { PHOTO_MAX_BYTES, checkPhoto } from './photo';
import { createMemoryTokenProvider, type MemoryTokenProvider } from './token';
import {
    createFakeFetch,
    emptyResponse,
    jsonResponse,
    problemResponse,
    type FakeFetch,
    type Responder,
} from './testing/fakeFetch';
import {
    CLIENT_UUID,
    IDEMPOTENCY_KEY,
    TOKEN,
    attachmentJson,
    forfeitReportJson,
    historyJson,
    judgeAssignmentsJson,
    judgeLockJson,
    judgeMyScoresJson,
    judgeRoundJson,
    judgeScoresSavedJson,
    profileJson,
    resultVersionJson,
} from './testing/fixtures';

function build(...responders: Responder[]): {
    client: ApiClient;
    fake: FakeFetch;
    tokens: MemoryTokenProvider;
} {
    const fake = createFakeFetch(...responders);
    const tokens = createMemoryTokenProvider(TOKEN);
    const client = createApiClient({ tokens, fetch: fake.fetch });

    return { client, fake, tokens };
}

async function failureOf(run: Promise<unknown>): Promise<unknown> {
    try {
        await run;
    } catch (error) {
        return error;
    }

    throw new Error('Expected the call to fail.');
}

function newResult() {
    return buildNewResultPayload({
        clientUuid: CLIENT_UUID,
        roundId: null,
        clientCreatedAt: null,
        entries: [
            { eventEntryId: 11, status: 'competing', rank: 1, rawScore: 78 },
        ],
        remarks: null,
        photosExpected: 1,
    });
}

function version(id: number, updatedHint: number) {
    return resultVersionJson({ id, version_number: updatedHint });
}

describe('submitResult', () => {
    it('defaults the Idempotency-Key to the client uuid so a retry reuses it', async () => {
        const { client, fake } = build(() =>
            jsonResponse(resultVersionJson(), 201),
        );

        await client.volunteer.submitResult(42, newResult());
        await client.volunteer.submitResult(42, newResult());

        expect(
            fake.calls.map((call) => call.headers.get('Idempotency-Key')),
        ).toEqual([CLIENT_UUID, CLIENT_UUID]);
    });

    it('lets the caller pick another key', async () => {
        const { client, fake } = build(() =>
            jsonResponse(resultVersionJson(), 201),
        );

        await client.volunteer.submitResult(42, newResult(), {
            idempotencyKey: IDEMPOTENCY_KEY,
        });

        expect(fake.last().headers.get('Idempotency-Key')).toBe(
            IDEMPOTENCY_KEY,
        );
    });

    it('sends the documented body', async () => {
        const { client, fake } = build(() =>
            jsonResponse(resultVersionJson(), 201),
        );

        await client.volunteer.submitResult(42, newResult());

        expect(fake.last().json()).toEqual({
            client_uuid: CLIENT_UUID,
            round_id: null,
            client_created_at: null,
            entries: [
                {
                    event_entry_id: 11,
                    status: 'competing',
                    rank: 1,
                    raw_score: 78,
                },
            ],
            remarks: null,
            photos_expected: 1,
        });
    });

    it('strips fields the schema does not know before sending an outbox payload', async () => {
        const { client, fake } = build(() =>
            jsonResponse(resultVersionJson(), 201),
        );
        const tampered = { ...newResult(), role: 'jpg_admin', created_by: 1 };

        await client.volunteer.submitResult(42, tampered);

        const sent = fake.last().json();

        expect(sent).not.toHaveProperty('role');
        expect(sent).not.toHaveProperty('created_by');
    });

    it('refuses a corrupt outbox payload without a request', async () => {
        const { client, fake } = build(() =>
            jsonResponse(resultVersionJson(), 201),
        );

        const error = await failureOf(
            client.volunteer.submitResult(42, { ...newResult(), entries: [] }),
        );

        expect(error).toBeInstanceOf(PayloadBuildError);
        expect(error instanceof PayloadBuildError && error.field).toBe(
            'entries',
        );
        expect(fake.calls).toHaveLength(0);
    });

    it('refuses an event id that is not a positive integer', async () => {
        const { client, fake } = build(() =>
            jsonResponse(resultVersionJson(), 201),
        );

        const error = await failureOf(
            client.volunteer.submitResult(0, newResult()),
        );

        expect(error).toBeInstanceOf(PayloadBuildError);
        expect(error instanceof PayloadBuildError && error.field).toBe(
            'eventId',
        );
        expect(fake.calls).toHaveLength(0);
    });
});

describe('forfeit reports', () => {
    it('generates a fresh key per call when none is given and keeps a given one', async () => {
        const { client, fake } = build(() =>
            jsonResponse(forfeitReportJson(), 201),
        );

        await client.volunteer.reportForfeit(42, {
            event_entry_id: 13,
            reason: 'No show',
        });
        await client.volunteer.reportForfeit(42, {
            event_entry_id: 13,
            reason: 'No show',
        });
        await client.volunteer.reportForfeit(
            42,
            { event_entry_id: 13, reason: 'No show' },
            { idempotencyKey: IDEMPOTENCY_KEY },
        );

        const keys = fake.calls.map(
            (call) => call.headers.get('Idempotency-Key') ?? '',
        );

        expect(keys.every(isUuidV4)).toBe(true);
        expect(keys[0]).not.toBe(keys[1]);
        expect(keys[2]).toBe(IDEMPOTENCY_KEY);
    });
});

describe('photos', () => {
    it('accepts exactly the largest allowed photo', async () => {
        const { client } = build(() => jsonResponse(attachmentJson(), 201));
        const blob = new Blob([new Uint8Array(PHOTO_MAX_BYTES)], {
            type: 'image/jpeg',
        });

        await expect(
            client.volunteer.attachResultPhoto(502, blob),
        ).resolves.toMatchObject({ id: 9 });
    });

    it.each([
        [
            'one byte over the limit',
            () =>
                new Blob([new Uint8Array(PHOTO_MAX_BYTES + 1)], {
                    type: 'image/jpeg',
                }),
            'too-large',
        ],
        ['an empty file', () => new Blob([], { type: 'image/jpeg' }), 'empty'],
        [
            'a png',
            () => new Blob([new Uint8Array(5)], { type: 'image/png' }),
            'unsupported-type',
        ],
        ['no type', () => new Blob([new Uint8Array(5)]), 'unsupported-type'],
    ])('refuses %s before any request', async (_label, make, reason) => {
        const { client, fake } = build(() =>
            jsonResponse(attachmentJson(), 201),
        );
        const blob = make();

        const result = checkPhoto(blob);
        const error = await failureOf(
            client.volunteer.attachResultPhoto(502, blob),
        );

        expect(result).toEqual({ ok: false, reason });
        expect(error).toBeInstanceOf(PayloadBuildError);
        expect(error instanceof PayloadBuildError && error.field).toBe('photo');
        expect(fake.calls).toHaveLength(0);
    });

    it('accepts a jpeg type with a charset suffix', () => {
        expect(
            checkPhoto(
                new Blob([new Uint8Array(5)], {
                    type: 'image/jpeg; charset=binary',
                }),
            ),
        ).toEqual({
            ok: true,
            mime: 'image/jpeg',
        });
    });
});

describe('history', () => {
    it('encodes the since moment with the +08:00 offset', async () => {
        const { client, fake } = build(() => jsonResponse(historyJson()));

        await client.volunteer.history({
            since: new Date('2026-12-14T05:10:00.000Z'),
        });

        expect(fake.last().url).toBe(
            '/api/v1/volunteer/results?since=2026-12-14T13%3A10%3A00%2B08%3A00',
        );
    });

    it('passes the limit and the cursor', async () => {
        const { client, fake } = build(() => jsonResponse(historyJson()));

        await client.volunteer.history({ limit: 100, cursor: 'abc' });

        expect(fake.last().url).toBe(
            '/api/v1/volunteer/results?limit=100&cursor=abc',
        );
    });

    it('sends no query for no filter', async () => {
        const { client, fake } = build(() => jsonResponse(historyJson()));

        await client.volunteer.history();

        expect(fake.last().url).toBe('/api/v1/volunteer/results');
    });

    it.each([
        ['zero', { limit: 0 }],
        ['101', { limit: 101 }],
        ['fractional', { limit: 1.5 }],
        ['an empty cursor', { cursor: '' }],
    ])(
        'refuses a limit or cursor that is %s before any request',
        async (_label, query) => {
            const { client, fake } = build(() => jsonResponse(historyJson()));

            const error = await failureOf(client.volunteer.history(query));

            expect(error).toBeInstanceOf(PayloadBuildError);
            expect(fake.calls).toHaveLength(0);
        },
    );

    it('follows the cursor through every page', async () => {
        const { client, fake } = build(
            () => jsonResponse(historyJson([version(1, 1)], 'c1')),
            () => jsonResponse(historyJson([version(2, 1)], 'c2')),
            () => jsonResponse(historyJson([version(3, 1)], null)),
        );
        const ids: number[] = [];

        for await (const page of client.volunteer.historyPages({ limit: 1 })) {
            ids.push(...page.items.map((item) => item.id));
        }

        expect(ids).toEqual([1, 2, 3]);
        expect(fake.calls.map((call) => call.url)).toEqual([
            '/api/v1/volunteer/results?limit=1',
            '/api/v1/volunteer/results?limit=1&cursor=c1',
            '/api/v1/volunteer/results?limit=1&cursor=c2',
        ]);
    });
});

describe('changesSince', () => {
    const since = new Date('2026-12-14T05:00:00.000Z');

    it('walks the pages with since and the cursor and dedupes by id', async () => {
        const { client, fake } = build(
            () =>
                jsonResponse(
                    historyJson(
                        [version(1, 1), version(2, 1)],
                        'c1',
                        '2026-12-14T13:10:00+08:00',
                    ),
                ),
            () =>
                jsonResponse(
                    historyJson(
                        [version(2, 2), version(3, 1)],
                        null,
                        '2026-12-14T13:20:00+08:00',
                    ),
                ),
        );

        const changes = await client.volunteer.changesSince(since);

        expect(
            changes.items.map((item) => [item.id, item.version_number]),
        ).toEqual([
            [1, 1],
            [2, 2],
            [3, 1],
        ]);
        expect(changes.complete).toBe(true);
        expect(changes.latest?.toISOString()).toBe('2026-12-14T05:20:00.000Z');
        expect(fake.calls.map((call) => call.url)).toEqual([
            '/api/v1/volunteer/results?limit=100&since=2026-12-14T13%3A00%3A00%2B08%3A00',
            '/api/v1/volunteer/results?limit=100&cursor=c1&since=2026-12-14T13%3A00%3A00%2B08%3A00',
        ]);
    });

    it('reports an incomplete catch-up when the page limit is reached', async () => {
        const { client } = build(
            () => jsonResponse(historyJson([version(1, 1)], 'c1')),
            () => jsonResponse(historyJson([version(2, 1)], 'c2')),
        );

        const changes = await client.volunteer.changesSince(since, {
            maxPages: 2,
        });

        expect(changes.complete).toBe(false);
        expect(changes.items).toHaveLength(2);
    });

    it('has no latest moment when nothing changed', async () => {
        const { client } = build(() =>
            jsonResponse(historyJson([], null, null)),
        );

        const changes = await client.volunteer.changesSince(since);

        expect(changes).toEqual({ items: [], latest: null, complete: true });
    });
});

describe('assignments', () => {
    it.each(['today', 'upcoming', 'finished'] as const)(
        'asks for the %s bucket',
        async (bucket) => {
            const { client, fake } = build(() => jsonResponse({ data: [] }));

            await client.volunteer.assignments({ bucket });

            expect(fake.last().url).toBe(
                '/api/v1/volunteer/assignments?bucket=' + bucket,
            );
        },
    );

    it('sends no query without a bucket and returns an empty list', async () => {
        const { client, fake } = build(() => jsonResponse({ data: [] }));

        await expect(client.volunteer.assignments()).resolves.toEqual([]);
        expect(fake.last().url).toBe('/api/v1/volunteer/assignments');
    });
});

describe('judge calls', () => {
    const payload = {
        revision: 1,
        scores: [{ event_entry_id: 31, criterion_id: 1, value: 27 }],
    };

    it('sends no Idempotency-Key unless the caller gives one, and then sends it', async () => {
        const { client, fake } = build(() =>
            jsonResponse(judgeScoresSavedJson()),
        );

        await client.judge.saveScores(7, payload);
        await client.judge.saveScores(7, payload, {
            idempotencyKey: IDEMPOTENCY_KEY,
        });

        expect(fake.calls[0]?.headers.has('Idempotency-Key')).toBe(false);
        expect(fake.calls[1]?.headers.get('Idempotency-Key')).toBe(
            IDEMPOTENCY_KEY,
        );
    });

    it('sends the scores as exact JSON numbers and returns the own scores of the revision', async () => {
        const { client, fake } = build(() =>
            jsonResponse(judgeScoresSavedJson()),
        );

        const saved = await client.judge.saveScores(
            7,
            buildJudgeScoresPayload({
                revision: 1,
                scores: [
                    { eventEntryId: 31, criterionId: 1, value: '9' },
                    { eventEntryId: 31, criterionId: 2, value: 8.5 },
                ],
            }),
        );

        expect(fake.last().json()).toEqual({
            revision: 1,
            scores: [
                { event_entry_id: 31, criterion_id: 1, value: 9 },
                { event_entry_id: 31, criterion_id: 2, value: 8.5 },
            ],
        });
        expect(saved).toEqual({
            scores: [
                { event_entry_id: 31, criterion_id: 1, value: 9 },
                { event_entry_id: 31, criterion_id: 2, value: 8.5 },
            ],
            revision: 1,
            locked: false,
        });
    });

    it('returns the lock with its revision and Manila time', async () => {
        const { client } = build(() => jsonResponse(judgeLockJson()));

        const lock = await client.judge.lockRound(7);

        expect(lock.locked).toBe(true);
        expect(lock.revision).toBe(1);
        expect(lock.locked_at.toISOString()).toBe('2026-12-14T06:00:00.000Z');
    });

    it('treats an empty body from a score save or a lock as a shape error', async () => {
        const { client } = build(() => emptyResponse(204));

        const save = await failureOf(client.judge.saveScores(7, payload));
        const lock = await failureOf(client.judge.lockRound(7));

        expect(save).toBeInstanceOf(ResponseShapeError);
        expect(save instanceof ResponseShapeError && save.reason).toBe(
            'empty-body',
        );
        expect(lock).toBeInstanceOf(ResponseShapeError);
    });

    it('exposes the revision of a round that is locked for the judge', async () => {
        const { client } = build(() =>
            problemResponse(409, 'round-locked', {
                detail: 'This round is locked for you. Ask COA to unlock it.',
                revision: 2,
            }),
        );

        const error = await failureOf(client.judge.saveScores(7, payload));

        expect(isRoundLocked(error)).toBe(true);
        expect(roundLockedRevision(error)).toBe(2);
        expect(isRetryable(error)).toBe(false);
    });

    it('names the missing scores when a lock is refused with a 422', async () => {
        const { client } = build(() =>
            problemResponse(422, 'validation-failed', {
                detail: 'The round cannot be locked yet.',
                errors: { scores: ['6 scores are still missing.'] },
            }),
        );

        const error = await failureOf(client.judge.lockRound(7));

        expect(isValidationFailed(error)).toBe(true);
        expect(fieldErrorsOf(error)).toEqual({
            scores: ['6 scores are still missing.'],
        });
    });

    it('names the score that is off the scale', async () => {
        const { client } = build(() =>
            problemResponse(422, 'validation-failed', {
                errors: {
                    'scores.0.value': [
                        'The value must be a multiple of 0.5 counted from 0.',
                    ],
                },
            }),
        );

        const error = await failureOf(client.judge.saveScores(7, payload));

        expect(Object.keys(fieldErrorsOf(error))).toEqual(['scores.0.value']);
    });

    it('accepts 500 scores in one request and refuses 501 before any request', async () => {
        const { client, fake } = build(() =>
            jsonResponse(judgeScoresSavedJson()),
        );
        const scores = (count: number) =>
            Array.from({ length: count }, (_value, index) => ({
                event_entry_id: index + 1,
                criterion_id: 1,
                value: 5,
            }));

        await client.judge.saveScores(7, { revision: 1, scores: scores(500) });
        const error = await failureOf(
            client.judge.saveScores(7, { revision: 1, scores: scores(501) }),
        );

        expect(fake.calls).toHaveLength(1);
        expect(error).toBeInstanceOf(PayloadBuildError);
        expect(error instanceof PayloadBuildError && error.field).toBe(
            'scores',
        );
    });

    it('refuses a score payload the scale could not allow', async () => {
        const { client, fake } = build(() => jsonResponse({}));

        const error = await failureOf(
            client.judge.saveScores(7, {
                revision: 1,
                scores: [{ event_entry_id: 31, criterion_id: 1, value: -1 }],
            }),
        );

        expect(error).toBeInstanceOf(PayloadBuildError);
        expect(fake.calls).toHaveLength(0);
    });

    it('turns a lockout at login into a rate limit with the seconds to wait', async () => {
        const { client, tokens } = build(() =>
            problemResponse(
                429,
                'rate-limited',
                {
                    detail: 'Too many attempts. Try again later.',
                    retry_after: 900,
                },
                { 'Retry-After': '900' },
            ),
        );

        const error = await failureOf(
            client.auth.loginJudge({ handle: 'HYS-J03', pin: '482913' }),
        );

        expect(isRateLimited(error)).toBe(true);
        expect(retryAfterSecondsOf(error)).toBe(900);
        expect(isRetryable(error)).toBe(true);
        expect(tokens.get()).toBe(TOKEN);
    });

    it('turns a wrong PIN and an unknown handle into the same 401', async () => {
        const body = { detail: 'The credentials are invalid.' };
        const wrong = build(() =>
            problemResponse(401, 'unauthenticated', body),
        );
        const unknown = build(() =>
            problemResponse(401, 'unauthenticated', body),
        );

        const first = await failureOf(
            wrong.client.auth.loginJudge({ handle: 'HYS-J03', pin: '999999' }),
        );
        const second = await failureOf(
            unknown.client.auth.loginJudge({
                handle: 'NOBODY-J9',
                pin: '999999',
            }),
        );

        expect(isUnauthenticated(first)).toBe(true);
        expect(JSON.stringify(first)).toBe(JSON.stringify(second));
    });

    it.each([
        [
            'round',
            () => judgeRoundJson({ rank: 1 }),
            (client: ApiClient) => client.judge.round(7),
        ],
        [
            'round entry',
            () =>
                judgeRoundJson({
                    entries: [
                        {
                            id: 31,
                            department_code: 'BC',
                            department_name: 'Business College',
                            order: 1,
                            total: 80,
                        },
                    ],
                }),
            (client: ApiClient) => client.judge.round(7),
        ],
        [
            'own scores',
            () => judgeMyScoresJson({ judges: [{ id: 1 }] }),
            (client: ApiClient) => client.judge.myScores(7),
        ],
        [
            'saved scores',
            () => judgeScoresSavedJson({ state: 'submitted' }),
            (client: ApiClient) => client.judge.saveScores(7, payload),
        ],
        [
            'lock',
            () => judgeLockJson({ tabulation: { id: 1 } }),
            (client: ApiClient) => client.judge.lockRound(7),
        ],
        [
            'assignments',
            () => judgeAssignmentsJson({ progress: '3 of 5' }),
            (client: ApiClient) => client.judge.assignments(),
        ],
        [
            'round summary',
            () =>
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
            (client: ApiClient) => client.judge.assignments(),
        ],
    ])(
        'rejects a %s response that carries a forbidden field',
        async (_label, body, call) => {
            const { client } = build(() => jsonResponse(body()));

            const error = await failureOf(call(client));

            expect(error).toBeInstanceOf(ResponseShapeError);
            expect(error instanceof ResponseShapeError && error.reason).toBe(
                'shape',
            );
        },
    );

    it('strips a harmless unknown field from a round', async () => {
        const { client } = build(() =>
            jsonResponse(judgeRoundJson({ colour: 'blue' })),
        );

        const round = await client.judge.round(7);

        expect(round).not.toHaveProperty('colour');
    });

    it('refuses a round id that is not a positive integer', async () => {
        const { client, fake } = build(() => jsonResponse(judgeRoundJson()));

        const error = await failureOf(client.judge.round(0));

        expect(error).toBeInstanceOf(PayloadBuildError);
        expect(error instanceof PayloadBuildError && error.field).toBe(
            'roundId',
        );
        expect(fake.calls).toHaveLength(0);
    });
});

describe('public calls', () => {
    it('sends no Authorization header on the public routes even when a token is held', async () => {
        const { client, fake } = build(() => jsonResponse({ status: 'ok' }));

        await client.health();

        expect(fake.last().headers.has('Authorization')).toBe(false);
    });
});

describe('the profile of a judge', () => {
    it('reads /me for a judge token', async () => {
        const { client } = build(() =>
            jsonResponse(
                profileJson({
                    kind: 'judge',
                    id: 4,
                    name: 'Judge Reyes',
                    username: null,
                    role: null,
                    department: null,
                    abilities: ['judge:event:42'],
                }),
            ),
        );

        await expect(client.me()).resolves.toMatchObject({
            kind: 'judge',
            role: null,
            department: null,
            abilities: ['judge:event:42'],
        });
    });
});
