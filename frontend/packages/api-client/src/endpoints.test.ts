import { describe, expect, it } from 'vite-plus/test';
import { createApiClient, type ApiClient } from './client';
import {
    NetworkError,
    PayloadBuildError,
    ProblemError,
    RequestAbortedError,
    ResponseShapeError,
    fieldErrorsOf,
    isForbidden,
    isIdempotencyKeyReused,
    isNotFound,
    isPayloadTooLarge,
    isRateLimited,
    isRetryable,
    isRoundLocked,
    isUnauthenticated,
    isUnsupportedMediaType,
    isValidationFailed,
    isVersionConflict,
    retryAfterSecondsOf,
    roundLockedRevision,
    versionConflictCurrent,
} from './errors';
import { isUuidV4 } from './idempotency';
import { createMemoryTokenProvider } from './token';
import {
    createFakeFetch,
    failingNetwork,
    hanging,
    jsonResponse,
    problemResponse,
    rawResponse,
    emptyResponse,
    type Responder,
} from './testing/fakeFetch';
import {
    CLIENT_UUID,
    IDEMPOTENCY_KEY,
    SECOND_KEY,
    TOKEN,
    assignmentJson,
    attachmentJson,
    forfeitReportJson,
    historyJson,
    judgeAssignmentsJson,
    judgeLockJson,
    judgeLoginJson,
    judgeMyScoresJson,
    judgeRoundJson,
    judgeScoresSavedJson,
    ndduBrandingJson,
    privacyNoticeJson,
    profileJson,
    publicStandingsJson,
    resultVersionJson,
    volunteerEventJson,
    volunteerLoginJson,
} from './testing/fixtures';
import type { CallOptions } from './http';

type Case = {
    name: string;
    method: 'GET' | 'POST' | 'PUT';
    path: string;
    auth: boolean;
    creates: boolean;
    body: 'none' | 'json' | 'form';
    success: () => Response;
    call: (client: ApiClient, options: CallOptions) => Promise<unknown>;
    check: (result: unknown) => void;
};

function photo(): Blob {
    return new Blob([new Uint8Array(32)], { type: 'image/jpeg' });
}

const entries = [
    { event_entry_id: 11, status: 'competing', rank: 1, raw_score: 78 },
    { event_entry_id: 12, status: 'competing', rank: 2, raw_score: 71.5 },
    { event_entry_id: 13, status: 'forfeit', rank: null, raw_score: null },
] as const;

const cases: Case[] = [
    {
        name: 'auth.loginVolunteer',
        method: 'POST',
        path: '/api/v1/auth/volunteer/login',
        auth: false,
        creates: false,
        body: 'json',
        success: () => jsonResponse(volunteerLoginJson()),
        call: (client, options) =>
            client.auth.loginVolunteer(
                { username: 'vic', password: 'secret-password' },
                options,
            ),
        check: (result) => {
            expect(result).toMatchObject({
                token: TOKEN,
                abilities: ['volunteer'],
                user: { username: 'vic', must_change_password: false },
            });
            expect(result).toHaveProperty('expires_at', expect.any(Date));
        },
    },
    {
        name: 'auth.loginJudge',
        method: 'POST',
        path: '/api/v1/auth/judge/login',
        auth: false,
        creates: false,
        body: 'json',
        success: () => jsonResponse(judgeLoginJson()),
        call: (client, options) =>
            client.auth.loginJudge(
                { handle: 'HYS-J03', pin: '482913' },
                options,
            ),
        check: (result) => {
            expect(result).toMatchObject({
                abilities: ['judge:event:42'],
                judge: {
                    handle: 'HYS-J03',
                    name: 'Judge Reyes',
                    assignment_id: 12,
                },
            });
        },
    },
    {
        name: 'auth.logout',
        method: 'POST',
        path: '/api/v1/auth/logout',
        auth: true,
        creates: false,
        body: 'none',
        success: () => emptyResponse(204),
        call: (client, options) => client.auth.logout(options),
        check: (result) => {
            expect(result).toBeUndefined();
        },
    },
    {
        name: 'auth.changePassword',
        method: 'POST',
        path: '/api/v1/me/password',
        auth: true,
        creates: false,
        body: 'json',
        success: () => emptyResponse(204),
        call: (client, options) =>
            client.auth.changePassword(
                { current_password: 'old', password: 'new-strong-password' },
                options,
            ),
        check: (result) => {
            expect(result).toBeUndefined();
        },
    },
    {
        name: 'me',
        method: 'GET',
        path: '/api/v1/me',
        auth: true,
        creates: false,
        body: 'none',
        success: () => jsonResponse(profileJson()),
        call: (client, options) => client.me(options),
        check: (result) => {
            expect(result).toMatchObject({
                id: 17,
                role: 'volunteer',
                abilities: ['volunteer'],
            });
        },
    },
    {
        name: 'volunteer.assignments',
        method: 'GET',
        path: '/api/v1/volunteer/assignments?bucket=today',
        auth: true,
        creates: false,
        body: 'none',
        success: () => jsonResponse({ data: [assignmentJson()] }),
        call: (client, options) =>
            client.volunteer.assignments({ bucket: 'today' }, options),
        check: (result) => {
            expect(result).toHaveLength(1);
            expect(result).toMatchObject([
                {
                    id: 42,
                    name: 'Basketball',
                    is_primary: true,
                    rehearsal: false,
                },
            ]);
        },
    },
    {
        name: 'volunteer.event',
        method: 'GET',
        path: '/api/v1/volunteer/events/42',
        auth: true,
        creates: false,
        body: 'none',
        success: () => jsonResponse(volunteerEventJson()),
        call: (client, options) => client.volunteer.event(42, options),
        check: (result) => {
            expect(result).toMatchObject({
                id: 42,
                rehearsal: false,
                entries: [{ id: 11 }, { id: 12 }],
                rounds: [
                    { id: 5, sequence: 1, kind: 'informational' },
                    { id: 6, sequence: 2, kind: 'judged' },
                ],
            });
        },
    },
    {
        name: 'volunteer.submitResult',
        method: 'POST',
        path: '/api/v1/volunteer/events/42/results',
        auth: true,
        creates: true,
        body: 'json',
        success: () => jsonResponse(resultVersionJson(), 201),
        call: (client, options) =>
            client.volunteer.submitResult(
                42,
                {
                    client_uuid: CLIENT_UUID,
                    round_id: null,
                    client_created_at: '2026-12-14T14:02:11+08:00',
                    entries: entries.map((entry) => ({ ...entry })),
                    remarks: 'Match ended on time',
                    photos_expected: 2,
                },
                options,
            ),
        check: (result) => {
            expect(result).toMatchObject({
                id: 502,
                version_number: 1,
                state: 'submitted',
                photos_pending: true,
            });
        },
    },
    {
        name: 'volunteer.editResult',
        method: 'PUT',
        path: '/api/v1/volunteer/results/502',
        auth: true,
        creates: false,
        body: 'json',
        success: () => jsonResponse(resultVersionJson({ version_number: 2 })),
        call: (client, options) =>
            client.volunteer.editResult(
                502,
                {
                    expected_version_number: 1,
                    client_uuid: CLIENT_UUID,
                    client_created_at: null,
                    entries: entries.map((entry) => ({ ...entry })),
                    remarks: null,
                    photos_expected: 2,
                },
                options,
            ),
        check: (result) => {
            expect(result).toMatchObject({ id: 502, version_number: 2 });
        },
    },
    {
        name: 'volunteer.attachResultPhoto',
        method: 'POST',
        path: '/api/v1/volunteer/results/502/attachments',
        auth: true,
        creates: true,
        body: 'form',
        success: () => jsonResponse(attachmentJson(), 201),
        call: (client, options) =>
            client.volunteer.attachResultPhoto(502, photo(), options),
        check: (result) => {
            expect(result).toMatchObject({
                id: 9,
                kind: 'score_sheet',
                mime: 'image/jpeg',
            });
        },
    },
    {
        name: 'volunteer.reportForfeit',
        method: 'POST',
        path: '/api/v1/volunteer/events/42/forfeit-reports',
        auth: true,
        creates: true,
        body: 'json',
        success: () => jsonResponse(forfeitReportJson(), 201),
        call: (client, options) =>
            client.volunteer.reportForfeit(
                42,
                { event_entry_id: 13, reason: 'No show' },
                options,
            ),
        check: (result) => {
            expect(result).toMatchObject({
                id: 3,
                status: 'reported',
                event_entry_id: 13,
            });
        },
    },
    {
        name: 'volunteer.attachForfeitPhoto',
        method: 'POST',
        path: '/api/v1/volunteer/forfeit-reports/3/attachments',
        auth: true,
        creates: true,
        body: 'form',
        success: () =>
            jsonResponse(
                attachmentJson({
                    kind: 'forfeit_photo',
                    result_version_id: null,
                    forfeit_report_id: 3,
                }),
                201,
            ),
        call: (client, options) =>
            client.volunteer.attachForfeitPhoto(3, photo(), options),
        check: (result) => {
            expect(result).toMatchObject({
                kind: 'forfeit_photo',
                forfeit_report_id: 3,
            });
        },
    },
    {
        name: 'volunteer.history',
        method: 'GET',
        path: '/api/v1/volunteer/results?limit=25',
        auth: true,
        creates: false,
        body: 'none',
        success: () => jsonResponse(historyJson()),
        call: (client, options) =>
            client.volunteer.history({ limit: 25 }, options),
        check: (result) => {
            expect(result).toMatchObject({
                nextCursor: null,
                items: [{ id: 502 }],
            });
        },
    },
    {
        name: 'volunteer.attachment',
        method: 'GET',
        path: '/api/v1/attachments/9',
        auth: true,
        creates: false,
        body: 'none',
        success: () =>
            new Response(new Uint8Array([1, 2, 3]), {
                status: 200,
                headers: { 'Content-Type': 'image/jpeg' },
            }),
        call: (client, options) => client.volunteer.attachment(9, options),
        check: (result) => {
            expect(result).toBeInstanceOf(Blob);
        },
    },
    {
        name: 'judge.assignments',
        method: 'GET',
        path: '/api/v1/judge/assignments',
        auth: true,
        creates: false,
        body: 'none',
        success: () => jsonResponse(judgeAssignmentsJson()),
        call: (client, options) => client.judge.assignments(options),
        check: (result) => {
            expect(result).toMatchObject({
                assignment_id: 12,
                event: { id: 42, name: 'Talent Show' },
                rounds: [
                    { id: 7, sequence: 1, locked: true },
                    { id: 8, sequence: 2, locked: false },
                ],
            });
        },
    },
    {
        name: 'judge.round',
        method: 'GET',
        path: '/api/v1/judge/rounds/7',
        auth: true,
        creates: false,
        body: 'none',
        success: () => jsonResponse(judgeRoundJson()),
        call: (client, options) => client.judge.round(7, options),
        check: (result) => {
            expect(result).toMatchObject({
                id: 7,
                scale: { min: 0, max: 10, step: 0.5 },
            });
        },
    },
    {
        name: 'judge.saveScores',
        method: 'PUT',
        path: '/api/v1/judge/rounds/7/scores',
        auth: true,
        creates: false,
        body: 'json',
        success: () => jsonResponse(judgeScoresSavedJson()),
        call: (client, options) =>
            client.judge.saveScores(
                7,
                {
                    revision: 1,
                    scores: [
                        { event_entry_id: 31, criterion_id: 1, value: 27 },
                        { event_entry_id: 31, criterion_id: 2, value: 35 },
                    ],
                },
                options,
            ),
        check: (result) => {
            expect(result).toMatchObject({
                revision: 1,
                locked: false,
                scores: [
                    { event_entry_id: 31, criterion_id: 1, value: 9 },
                    { value: 8.5 },
                ],
            });
        },
    },
    {
        name: 'judge.lockRound',
        method: 'POST',
        path: '/api/v1/judge/rounds/7/lock',
        auth: true,
        creates: false,
        body: 'none',
        success: () => jsonResponse(judgeLockJson()),
        call: (client, options) => client.judge.lockRound(7, options),
        check: (result) => {
            expect(result).toMatchObject({ revision: 1, locked: true });
            expect(result).toHaveProperty('locked_at', expect.any(Date));
        },
    },
    {
        name: 'judge.myScores',
        method: 'GET',
        path: '/api/v1/judge/rounds/7/my-scores',
        auth: true,
        creates: false,
        body: 'none',
        success: () => jsonResponse(judgeMyScoresJson()),
        call: (client, options) => client.judge.myScores(7, options),
        check: (result) => {
            expect(result).toMatchObject({
                revision: 1,
                locked: false,
                scores: [{ value: 9 }, { value: 8.5 }],
            });
        },
    },
    {
        name: 'privacyNotice',
        method: 'GET',
        path: '/api/v1/privacy-notice',
        auth: false,
        creates: false,
        body: 'none',
        success: () => jsonResponse(privacyNoticeJson()),
        call: (client, options) => client.privacyNotice(options),
        check: (result) => {
            expect(result).toEqual({
                notice: 'We collect only what the event needs.',
            });
        },
    },
    {
        name: 'branding',
        method: 'GET',
        path: '/api/v1/branding',
        auth: false,
        creates: false,
        body: 'none',
        success: () => jsonResponse(ndduBrandingJson()),
        call: (client, options) => client.branding(options),
        check: (result) => {
            expect(result).toMatchObject({
                public: { title: 'NDDU Intramurals' },
                panels: { tabulator: { label: 'COA' } },
            });
        },
    },
    {
        name: 'maintenanceBanner',
        method: 'GET',
        path: '/api/v1/maintenance-banner',
        auth: false,
        creates: false,
        body: 'none',
        success: () => jsonResponse({ banner: 'Back at 5 pm' }),
        call: (client, options) => client.maintenanceBanner(options),
        check: (result) => {
            expect(result).toEqual({ banner: 'Back at 5 pm' });
        },
    },
    {
        name: 'publicStandings',
        method: 'GET',
        path: '/api/v1/public/standings',
        auth: false,
        creates: false,
        body: 'none',
        success: () => jsonResponse(publicStandingsJson()),
        call: (client, options) => client.publicStandings(options),
        check: (result) => {
            expect(result).toMatchObject({
                version: 17,
                final: false,
                standings: [{ rank: 1 }],
            });
        },
    },
    {
        name: 'health',
        method: 'GET',
        path: '/api/v1/health',
        auth: false,
        creates: false,
        body: 'none',
        success: () => jsonResponse({ status: 'ok' }),
        call: (client, options) => client.health(options),
        check: (result) => {
            expect(result).toEqual({ status: 'ok' });
        },
    },
    {
        name: 'broadcasting.authorize',
        method: 'POST',
        path: '/broadcasting/auth',
        auth: true,
        creates: false,
        body: 'json',
        success: () => jsonResponse({ auth: 'key:signature' }),
        call: (client, options) =>
            client.broadcasting.authorize(
                { socket_id: '123.456', channel_name: 'private-user.17' },
                options,
            ),
        check: (result) => {
            expect(result).toEqual({ auth: 'key:signature' });
        },
    },
];

function build(responder: Responder) {
    const tokens = createMemoryTokenProvider(TOKEN);
    const fake = createFakeFetch(responder);
    const client = createApiClient({
        tokens,
        fetch: fake.fetch,
        now: () => new Date('2026-12-14T06:00:00.000Z'),
    });

    return { tokens, fake, client };
}

async function failureOf(run: Promise<unknown>): Promise<unknown> {
    try {
        await run;
    } catch (error) {
        return error;
    }

    throw new Error('Expected the call to fail.');
}

describe.each(cases)('$name', (endpoint) => {
    it('calls the route with the right method, path and credentials', async () => {
        const { client, fake } = build(endpoint.success);

        const result = await endpoint.call(client, {});
        const call = fake.last();

        expect(call.method).toBe(endpoint.method);
        expect(call.url).toBe(endpoint.path);
        expect(call.headers.get('Authorization')).toBe(
            endpoint.auth ? `Bearer ${TOKEN}` : null,
        );
        expect(fake.calls).toHaveLength(1);
        endpoint.check(result);
    });

    it('sends the body kind the API expects', async () => {
        const { client, fake } = build(endpoint.success);

        await endpoint.call(client, {});
        const call = fake.last();

        if (endpoint.body === 'none') {
            expect(call.body).toBeUndefined();
            expect(call.headers.has('Content-Type')).toBe(false);
        }

        if (endpoint.body === 'json') {
            expect(call.headers.get('Content-Type')).toBe('application/json');
            expect(call.json()).toBeTypeOf('object');
        }

        if (endpoint.body === 'form') {
            expect(call.headers.has('Content-Type')).toBe(false);
            expect(call.form().has('photo')).toBe(true);
        }
    });

    it(
        endpoint.creates
            ? 'always sends an Idempotency-Key'
            : 'sends no Idempotency-Key unless given',
        async () => {
            const { client, fake } = build(endpoint.success);

            await endpoint.call(client, {});
            const key = fake.last().headers.get('Idempotency-Key');

            if (endpoint.creates) {
                expect(key).not.toBeNull();
                expect(isUuidV4(key ?? '')).toBe(true);
            } else {
                expect(key).toBeNull();
            }
        },
    );

    if (endpoint.creates) {
        it('uses the key it is given and reuses it on a retry', async () => {
            const { client, fake } = build(endpoint.success);

            await endpoint.call(client, { idempotencyKey: IDEMPOTENCY_KEY });
            await endpoint.call(client, { idempotencyKey: IDEMPOTENCY_KEY });

            expect(
                fake.calls.map((call) => call.headers.get('Idempotency-Key')),
            ).toEqual([IDEMPOTENCY_KEY, IDEMPOTENCY_KEY]);
        });

        it('accepts the replayed 200 as the same result', async () => {
            const created = build(endpoint.success);
            const replayed = build(() => {
                const response = endpoint.success();

                return new Response(response.body, {
                    status: 200,
                    headers: {
                        'Content-Type':
                            response.headers.get('Content-Type') ?? '',
                        'Idempotency-Replayed': 'true',
                    },
                });
            });

            await endpoint.call(created.client, { idempotencyKey: SECOND_KEY });
            await expect(
                endpoint.call(replayed.client, { idempotencyKey: SECOND_KEY }),
            ).resolves.toBeDefined();
        });

        it('refuses a key that is not a UUID v4 before any request', async () => {
            const { client, fake } = build(endpoint.success);

            const error = await failureOf(
                endpoint.call(client, { idempotencyKey: 'not-a-key' }),
            );

            expect(error).toBeInstanceOf(PayloadBuildError);
            expect(error instanceof PayloadBuildError && error.field).toBe(
                'Idempotency-Key',
            );
            expect(fake.calls).toHaveLength(0);
        });
    }

    describe('failures', () => {
        it('turns a 422 into a validation failure with its field errors', async () => {
            const { client } = build(() =>
                problemResponse(422, 'validation-failed', {
                    errors: {
                        'entries.1.rank': [
                            'Ranks must be a valid ordering with no gaps.',
                        ],
                    },
                }),
            );

            const error = await failureOf(endpoint.call(client, {}));

            expect(isValidationFailed(error)).toBe(true);
            expect(fieldErrorsOf(error)).toEqual({
                'entries.1.rank': [
                    'Ranks must be a valid ordering with no gaps.',
                ],
            });
            expect(isRetryable(error)).toBe(false);
        });

        it('turns a 401 into an unauthenticated error', async () => {
            const { client, tokens } = build(() =>
                problemResponse(401, 'unauthenticated'),
            );

            const error = await failureOf(endpoint.call(client, {}));

            expect(isUnauthenticated(error)).toBe(true);
            expect(isRetryable(error)).toBe(false);
            expect(tokens.get()).toBe(endpoint.auth ? null : TOKEN);
        });

        it('turns a 403 into a forbidden error', async () => {
            const { client } = build(() => problemResponse(403, 'forbidden'));

            expect(
                isForbidden(await failureOf(endpoint.call(client, {}))),
            ).toBe(true);
        });

        it('turns a 404 into a not-found error', async () => {
            const { client } = build(() => problemResponse(404, 'not-found'));

            expect(isNotFound(await failureOf(endpoint.call(client, {})))).toBe(
                true,
            );
        });

        it('turns a 409 into a version conflict that carries the current state', async () => {
            const { client } = build(() =>
                problemResponse(409, 'version-conflict', {
                    detail: 'The result was already reviewed.',
                    current: { version_number: 2, state: 'approved' },
                    retryable: false,
                }),
            );

            const error = await failureOf(endpoint.call(client, {}));

            expect(isVersionConflict(error)).toBe(true);
            expect(error instanceof ProblemError && error.retryable).toBe(
                false,
            );
            expect(isRoundLocked(error)).toBe(false);
            expect(versionConflictCurrent(error)).toEqual({
                versionNumber: 2,
                state: 'approved',
            });
            expect(isRetryable(error)).toBe(false);
        });

        it('retries a 409 only when the server says the request is still being processed', async () => {
            const { client } = build(() =>
                problemResponse(409, 'version-conflict', {
                    detail: 'The same request is still being processed. Retry shortly.',
                    retryable: true,
                }),
            );

            const error = await failureOf(endpoint.call(client, {}));

            expect(isVersionConflict(error)).toBe(true);
            expect(error instanceof ProblemError && error.retryable).toBe(true);
            expect(isRetryable(error)).toBe(true);
        });

        it('turns a 409 round-locked into a round-locked error with its revision', async () => {
            const { client } = build(() =>
                problemResponse(409, 'round-locked', { revision: 2 }),
            );

            const error = await failureOf(endpoint.call(client, {}));

            expect(isRoundLocked(error)).toBe(true);
            expect(isVersionConflict(error)).toBe(false);
            expect(roundLockedRevision(error)).toBe(2);
            expect(isRetryable(error)).toBe(false);
        });

        it('turns a 413 into a payload-too-large error', async () => {
            const { client } = build(() =>
                problemResponse(413, 'payload-too-large', {
                    limit_bytes: 1572864,
                }),
            );

            const error = await failureOf(endpoint.call(client, {}));

            expect(isPayloadTooLarge(error)).toBe(true);
            expect(
                error instanceof ProblemError &&
                    error.extensions['limit_bytes'],
            ).toBe(1572864);
        });

        it('turns a 415 into an unsupported-media-type error', async () => {
            const { client } = build(() =>
                problemResponse(415, 'unsupported-media-type'),
            );

            expect(
                isUnsupportedMediaType(
                    await failureOf(endpoint.call(client, {})),
                ),
            ).toBe(true);
        });

        it('turns a 422 key reuse into its own error, not a validation failure', async () => {
            const { client } = build(() =>
                problemResponse(422, 'idempotency-key-reused'),
            );

            const error = await failureOf(endpoint.call(client, {}));

            expect(isIdempotencyKeyReused(error)).toBe(true);
            expect(isValidationFailed(error)).toBe(false);
        });

        it('turns a 429 into a rate-limited error with the Retry-After seconds', async () => {
            const { client } = build(() =>
                problemResponse(
                    429,
                    'rate-limited',
                    { retry_after: 30 },
                    { 'Retry-After': '30' },
                ),
            );

            const error = await failureOf(endpoint.call(client, {}));

            expect(isRateLimited(error)).toBe(true);
            expect(retryAfterSecondsOf(error)).toBe(30);
            expect(isRetryable(error)).toBe(true);
        });

        it('turns a 500 into a retryable server error with its request id', async () => {
            const { client } = build(() =>
                problemResponse(500, 'server-error', { request_id: 'req-7' }),
            );

            const error = await failureOf(endpoint.call(client, {}));

            expect(error).toBeInstanceOf(ProblemError);
            expect(error instanceof ProblemError && error.status).toBe(500);
            expect(
                error instanceof ProblemError && error.extensions['request_id'],
            ).toBe('req-7');
            expect(isRetryable(error)).toBe(true);
        });

        it('turns a lost connection into a NetworkError', async () => {
            const { client } = build(failingNetwork());

            const error = await failureOf(endpoint.call(client, {}));

            expect(error).toBeInstanceOf(NetworkError);
            expect(isRetryable(error)).toBe(true);
        });

        it('turns malformed JSON into a shape error', async () => {
            const { client } = build(() => rawResponse('{"data":['));

            if (
                endpoint.name === 'auth.logout' ||
                endpoint.name === 'auth.changePassword'
            ) {
                await expect(
                    endpoint.call(client, {}),
                ).resolves.toBeUndefined();

                return;
            }

            const error = await failureOf(endpoint.call(client, {}));

            expect(error).toBeInstanceOf(ResponseShapeError);
        });

        it('turns an abort into RequestAbortedError', async () => {
            const { client } = build(hanging());
            const controller = new AbortController();
            const pending = failureOf(
                endpoint.call(client, { signal: controller.signal }),
            );

            controller.abort();

            expect(await pending).toBeInstanceOf(RequestAbortedError);
        });
    });
});
