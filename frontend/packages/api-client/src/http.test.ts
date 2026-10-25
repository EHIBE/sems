import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { createApiClient, type ApiClient } from './client';
import {
    NetworkError,
    PayloadBuildError,
    ProblemError,
    RequestAbortedError,
    ResponseShapeError,
    isRetryable,
    isUnauthenticated,
} from './errors';
import { DEFAULT_TIMEOUT_MS, DEFAULT_UPLOAD_TIMEOUT_MS } from './http';
import { createMemoryTokenProvider, type MemoryTokenProvider } from './token';
import {
    createFakeFetch,
    emptyResponse,
    failingNetwork,
    hanging,
    htmlResponse,
    jsonResponse,
    problemResponse,
    rawResponse,
    type FakeFetch,
    type Responder,
} from './testing/fakeFetch';
import {
    CLIENT_UUID,
    TOKEN,
    attachmentJson,
    profileJson,
    resultVersionJson,
} from './testing/fixtures';

const NOW = new Date('2026-12-14T06:00:00.000Z');

type Setup = {
    tokens: MemoryTokenProvider;
    fake: FakeFetch;
    client: ApiClient;
};

function setup(
    responders: Responder[],
    token: string | null = TOKEN,
    baseUrl?: string,
): Setup {
    const tokens = createMemoryTokenProvider(token);
    const fake = createFakeFetch(...responders);
    const client = createApiClient({
        tokens,
        fetch: fake.fetch,
        now: () => NOW,
        baseUrl,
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

function ownData(error: unknown): string {
    return error instanceof Error ? JSON.stringify(Object.entries(error)) : '';
}

function photo(type = 'image/jpeg', bytes = 10): Blob {
    return new Blob([new Uint8Array(bytes)], { type });
}

afterEach(() => {
    vi.useRealTimers();
});

describe('request building', () => {
    it('sends the bearer token and the fixed request options on a read', async () => {
        const { client, fake } = setup([() => jsonResponse(profileJson())]);

        await client.me();

        const call = fake.last();

        expect(call.method).toBe('GET');
        expect(call.headers.get('Authorization')).toBe(`Bearer ${TOKEN}`);
        expect(call.headers.get('Accept')).toBe('application/json');
        expect(call.headers.has('Content-Type')).toBe(false);
        expect(call.credentials).toBe('omit');
        expect(call.cache).toBe('no-store');
        expect(call.body).toBeUndefined();
    });

    it('sends JSON bodies with a JSON content type', async () => {
        const { client, fake } = setup([() => emptyResponse()]);

        await client.auth.changePassword({
            current_password: 'a',
            password: 'b',
        });

        const call = fake.last();

        expect(call.headers.get('Content-Type')).toBe('application/json');
        expect(call.json()).toEqual({ current_password: 'a', password: 'b' });
    });

    it('sends photos as multipart without setting the content type', async () => {
        const { client, fake } = setup([
            () => jsonResponse(attachmentJson(), 201),
        ]);

        await client.volunteer.attachResultPhoto(502, photo());

        const call = fake.last();
        const file = call.form().get('photo');

        expect(call.headers.has('Content-Type')).toBe(false);
        expect(file).toBeInstanceOf(File);
        expect(file instanceof File && file.name).toBe('photo.jpg');
        expect(file instanceof File && file.type).toBe('image/jpeg');
    });

    it('names a webp photo accordingly', async () => {
        const { client, fake } = setup([
            () => jsonResponse(attachmentJson(), 201),
        ]);

        await client.volunteer.attachResultPhoto(502, photo('image/webp'));

        const file = fake.last().form().get('photo');

        expect(file instanceof File && file.name).toBe('photo.webp');
    });

    it('prefixes the base URL', async () => {
        const { client, fake } = setup(
            [() => jsonResponse(profileJson())],
            TOKEN,
            'https://sems.example',
        );

        await client.me();

        expect(fake.last().url).toBe('https://sems.example/api/v1/me');
    });

    it('sends no bearer token to the login routes even when one is held', async () => {
        const { client, fake } = setup([
            () => problemResponse(401, 'unauthenticated'),
        ]);

        await failureOf(
            client.auth.loginVolunteer({ username: 'vic', password: 'x' }),
        );

        expect(fake.last().headers.has('Authorization')).toBe(false);
    });

    it('keeps the held token when a login fails', async () => {
        const { client, tokens } = setup([
            () => problemResponse(401, 'unauthenticated'),
        ]);

        await failureOf(
            client.auth.loginVolunteer({ username: 'vic', password: 'x' }),
        );

        expect(tokens.get()).toBe(TOKEN);
    });
});

describe('the session', () => {
    it.each([[null], ['']])(
        'fails locally with a 401 and sends nothing when the token is %j',
        async (token) => {
            const { client, fake } = setup(
                [() => jsonResponse(profileJson())],
                token,
            );

            const error = await failureOf(client.me());

            expect(isUnauthenticated(error)).toBe(true);
            expect(fake.calls).toHaveLength(0);
        },
    );

    it('clears the token on a 401 from the server', async () => {
        const { client, tokens } = setup([
            () => problemResponse(401, 'unauthenticated'),
        ]);

        const error = await failureOf(client.me());

        expect(isUnauthenticated(error)).toBe(true);
        expect(tokens.get()).toBeNull();
    });

    it('keeps a newer token when a late 401 answers an older request', async () => {
        const newer = '18|sems_newerTokenAfterRelogin';
        const tokens = createMemoryTokenProvider(TOKEN);
        const fake = createFakeFetch(() => {
            tokens.set(newer);

            return problemResponse(401, 'unauthenticated');
        });
        const client = createApiClient({ tokens, fetch: fake.fetch });

        const error = await failureOf(client.me());

        expect(isUnauthenticated(error)).toBe(true);
        expect(tokens.get()).toBe(newer);
    });

    it('keeps the token on every other failure', async () => {
        const statuses: Array<[number, string]> = [
            [403, 'forbidden'],
            [404, 'not-found'],
            [409, 'version-conflict'],
            [422, 'validation-failed'],
            [429, 'rate-limited'],
            [500, 'server-error'],
        ];

        for (const [status, slug] of statuses) {
            const { client, tokens } = setup([
                () => problemResponse(status, slug),
            ]);

            await failureOf(client.me());

            expect(tokens.get()).toBe(TOKEN);
        }
    });

    it('clears the token on a 401 that is not a problem document', async () => {
        const { client, tokens } = setup([() => htmlResponse(401)]);

        const error = await failureOf(client.me());

        expect(isUnauthenticated(error)).toBe(true);
        expect(tokens.get()).toBeNull();
    });
});

describe('failures', () => {
    it('turns a network failure into a retryable NetworkError', async () => {
        const { client } = setup([failingNetwork()]);

        const error = await failureOf(client.me());

        expect(error).toBeInstanceOf(NetworkError);
        expect(error instanceof NetworkError && error.kind).toBe('network');
        expect(isRetryable(error)).toBe(true);
    });

    it('turns a non-JSON gateway page into a generic ProblemError without its body', async () => {
        const { client } = setup([
            () => htmlResponse(502, '<html>secret internals</html>'),
        ]);

        const error = await failureOf(client.me());

        expect(error).toBeInstanceOf(ProblemError);
        expect(error instanceof ProblemError && error.status).toBe(502);
        expect(error instanceof ProblemError && error.type).toBe('about:blank');
        expect(error instanceof ProblemError && error.slug).toBe(
            'server-error',
        );
        expect(String(error)).not.toContain('secret internals');
        expect(isRetryable(error)).toBe(true);
    });

    it('reads Retry-After from a 503 maintenance response', async () => {
        const { client } = setup([
            () =>
                problemResponse(
                    503,
                    'server-error',
                    { request_id: 'req-1' },
                    { 'Retry-After': '120' },
                ),
        ]);

        const error = await failureOf(client.me());

        expect(error instanceof ProblemError && error.retryAfterSeconds).toBe(
            120,
        );
        expect(
            error instanceof ProblemError && error.extensions['request_id'],
        ).toBe('req-1');
    });

    it('reads an HTTP-date Retry-After against the injected clock', async () => {
        const { client } = setup([
            () =>
                problemResponse(
                    429,
                    'rate-limited',
                    {},
                    { 'Retry-After': 'Mon, 14 Dec 2026 06:00:45 GMT' },
                ),
        ]);

        const error = await failureOf(client.me());

        expect(error instanceof ProblemError && error.retryAfterSeconds).toBe(
            45,
        );
    });

    it('survives a problem content type with a body that is not JSON', async () => {
        const { client } = setup([
            () => rawResponse('{broken', 500, 'application/problem+json'),
        ]);

        const error = await failureOf(client.me());

        expect(error).toBeInstanceOf(ProblemError);
        expect(error instanceof ProblemError && error.status).toBe(500);
    });

    it('reports malformed JSON on a success status as a shape error', async () => {
        const { client } = setup([() => rawResponse('{"id":')]);

        const error = await failureOf(client.me());

        expect(error).toBeInstanceOf(ResponseShapeError);
        expect(error instanceof ResponseShapeError && error.reason).toBe(
            'malformed-json',
        );
        expect(isRetryable(error)).toBe(false);
    });

    it('reports an HTML success page, such as a captive portal, as a shape error', async () => {
        const { client } = setup([
            () =>
                new Response('<html>Sign in to Wi-Fi</html>', {
                    status: 200,
                    headers: { 'Content-Type': 'text/html' },
                }),
        ]);

        const error = await failureOf(client.me());

        expect(error instanceof ResponseShapeError && error.reason).toBe(
            'unexpected-content-type',
        );
    });

    it('reports an empty success body where JSON is required', async () => {
        const { client } = setup([() => emptyResponse(200)]);

        const error = await failureOf(client.me());

        expect(error instanceof ResponseShapeError && error.reason).toBe(
            'empty-body',
        );
    });

    it('reports a body that does not match the schema with the failing path', async () => {
        const { client } = setup([
            () => jsonResponse({ ...profileJson(), id: 'seventeen' }),
        ]);

        const error = await failureOf(client.me());

        expect(error).toBeInstanceOf(ResponseShapeError);
        expect(error instanceof ResponseShapeError && error.reason).toBe(
            'shape',
        );
        expect(
            error instanceof ResponseShapeError && error.issues[0]?.path,
        ).toBe('id');
        expect(String(error)).not.toContain('seventeen');
    });

    it('accepts a 204 and a bodied 200 on the empty endpoints', async () => {
        const first = setup([() => emptyResponse(204)]);
        const second = setup([() => jsonResponse({ ok: true })]);

        await expect(first.client.auth.logout()).resolves.toBeUndefined();
        await expect(second.client.auth.logout()).resolves.toBeUndefined();
    });

    it('refuses a photo download that is not an image', async () => {
        const { client } = setup([
            () =>
                new Response('<html></html>', {
                    status: 200,
                    headers: { 'Content-Type': 'text/html' },
                }),
        ]);

        const error = await failureOf(client.volunteer.attachment(9));

        expect(error instanceof ResponseShapeError && error.reason).toBe(
            'unexpected-content-type',
        );
    });

    it('returns a photo download as a blob', async () => {
        const { client } = setup([
            () =>
                new Response(new Uint8Array([1, 2, 3]), {
                    status: 200,
                    headers: { 'Content-Type': 'image/webp' },
                }),
        ]);

        const blob = await client.volunteer.attachment(9);

        expect(blob.type).toBe('image/webp');
        expect(blob.size).toBe(3);
    });
});

describe('timeouts and aborts', () => {
    it('times out a JSON call after the default timeout', async () => {
        vi.useFakeTimers();

        const { client } = setup([hanging()]);
        const failure = failureOf(client.me());

        await vi.advanceTimersByTimeAsync(DEFAULT_TIMEOUT_MS - 1);
        let settled = false;
        void failure.then(() => {
            settled = true;
        });
        await vi.advanceTimersByTimeAsync(0);
        expect(settled).toBe(false);

        await vi.advanceTimersByTimeAsync(1);
        const error = await failure;

        expect(error).toBeInstanceOf(NetworkError);
        expect(error instanceof NetworkError && error.kind).toBe('timeout');
        expect(isRetryable(error)).toBe(true);
    });

    it('allows an upload a longer timeout', async () => {
        vi.useFakeTimers();

        const { client } = setup([hanging()]);
        const failure = failureOf(
            client.volunteer.attachResultPhoto(502, photo()),
        );
        let settled = false;

        void failure.then(() => {
            settled = true;
        });
        await vi.advanceTimersByTimeAsync(DEFAULT_UPLOAD_TIMEOUT_MS - 1);
        expect(settled).toBe(false);

        await vi.advanceTimersByTimeAsync(1);
        const error = await failure;

        expect(error instanceof NetworkError && error.kind).toBe('timeout');
    });

    it('takes a per-call timeout', async () => {
        vi.useFakeTimers();

        const { client } = setup([hanging()]);
        const failure = failureOf(client.me({ timeoutMs: 250 }));

        await vi.advanceTimersByTimeAsync(250);

        expect(await failure).toBeInstanceOf(NetworkError);
    });

    it('takes the timeouts from the client options', async () => {
        vi.useFakeTimers();

        const tokens = createMemoryTokenProvider(TOKEN);
        const fake = createFakeFetch(hanging());
        const client = createApiClient({
            tokens,
            fetch: fake.fetch,
            timeoutMs: 500,
        });
        const failure = failureOf(client.me());

        await vi.advanceTimersByTimeAsync(500);

        expect(await failure).toBeInstanceOf(NetworkError);
    });

    it('clears the timer when the call finishes', async () => {
        vi.useFakeTimers();

        const { client } = setup([() => jsonResponse(profileJson())]);

        await client.me();

        expect(vi.getTimerCount()).toBe(0);
    });

    it('clears the timer when the call fails', async () => {
        vi.useFakeTimers();

        const { client } = setup([() => problemResponse(500, 'server-error')]);

        await failureOf(client.me());

        expect(vi.getTimerCount()).toBe(0);
    });

    it('turns a caller abort into RequestAbortedError, not a network error', async () => {
        const { client } = setup([hanging()]);
        const controller = new AbortController();
        const failure = failureOf(client.me({ signal: controller.signal }));

        controller.abort();
        const error = await failure;

        expect(error).toBeInstanceOf(RequestAbortedError);
        expect(isRetryable(error)).toBe(false);
    });

    it('does not call fetch when the signal is already aborted', async () => {
        const { client, fake } = setup([() => jsonResponse(profileJson())]);
        const controller = new AbortController();

        controller.abort();
        const error = await failureOf(client.me({ signal: controller.signal }));

        expect(error).toBeInstanceOf(RequestAbortedError);
        expect(fake.calls).toHaveLength(0);
    });

    it('aborts the underlying request when the caller aborts', async () => {
        const { client, fake } = setup([hanging()]);
        const controller = new AbortController();
        const failure = failureOf(client.me({ signal: controller.signal }));

        controller.abort();
        await failure;

        expect(fake.last().signal?.aborted).toBe(true);
    });

    it('stops listening to the caller signal once the call is done', async () => {
        const { client } = setup([() => jsonResponse(profileJson())]);
        const controller = new AbortController();
        const remove = vi.spyOn(controller.signal, 'removeEventListener');

        await client.me({ signal: controller.signal });

        expect(remove).toHaveBeenCalledWith('abort', expect.any(Function));
    });
});

describe('what an error may reveal', () => {
    const bad = 'not json';

    async function scenarios(): Promise<unknown[]> {
        const errors: unknown[] = [];
        const responders: Responder[] = [
            () => problemResponse(401, 'unauthenticated'),
            () => problemResponse(403, 'forbidden'),
            () =>
                problemResponse(409, 'version-conflict', {
                    current: { version_number: 2, state: 'approved' },
                }),
            () =>
                problemResponse(422, 'validation-failed', {
                    errors: { reason: ['Too short.'] },
                }),
            () => problemResponse(500, 'server-error'),
            () => htmlResponse(502),
            () => rawResponse(bad),
            () => jsonResponse({ unexpected: true }),
            failingNetwork(),
        ];

        for (const responder of responders) {
            const { client } = setup([responder]);

            errors.push(await failureOf(client.me()));
        }

        const aborting = setup([hanging()]);
        const controller = new AbortController();
        const pending = failureOf(
            aborting.client.me({ signal: controller.signal }),
        );

        controller.abort();
        errors.push(await pending);

        const noToken = setup([], null);

        errors.push(await failureOf(noToken.client.me()));

        return errors;
    }

    it('never carries the bearer token in its message, stack or JSON', async () => {
        for (const error of await scenarios()) {
            expect(error).toBeInstanceOf(Error);

            if (!(error instanceof Error)) {
                continue;
            }

            expect(error.message).not.toContain(TOKEN);
            expect(error.stack ?? '').not.toContain(TOKEN);
            expect(String(error)).not.toContain(TOKEN);
            expect(JSON.stringify(error)).not.toContain(TOKEN);
            expect(ownData(error)).not.toContain(TOKEN);
            expect(error.cause).toBeUndefined();
        }
    });

    it('never carries a submitted password or PIN', async () => {
        const { client } = setup([
            () => problemResponse(401, 'unauthenticated'),
        ]);
        const error = await failureOf(
            client.auth.loginVolunteer({
                username: 'vic',
                password: 'hunter2hunter2',
            }),
        );

        expect(JSON.stringify(error)).not.toContain('hunter2hunter2');
        expect(String(error)).not.toContain('hunter2hunter2');

        const payloadError = await failureOf(
            client.auth.loginJudge({ handle: 'HYS-J03', pin: '12345' }),
        );

        expect(payloadError).toBeInstanceOf(PayloadBuildError);
        expect(String(payloadError)).not.toContain('12345');
        expect(ownData(payloadError)).not.toContain('12345');
    });

    it('never puts the idempotency key or the result payload in an error', async () => {
        const { client } = setup([
            () => problemResponse(422, 'idempotency-key-reused'),
        ]);
        const error = await failureOf(
            client.volunteer.reportForfeit(
                42,
                { event_entry_id: 13, reason: 'Private reason text' },
                { idempotencyKey: CLIENT_UUID },
            ),
        );

        expect(JSON.stringify(error)).not.toContain(CLIENT_UUID);
        expect(JSON.stringify(error)).not.toContain('Private reason text');
    });

    it('does not echo the server body of an unexpected success', async () => {
        const { client } = setup([
            () =>
                jsonResponse({ ...resultVersionJson(), id: 'secret-id-value' }),
        ]);
        const error = await failureOf(
            client.volunteer.editResult(502, {
                expected_version_number: 1,
                client_uuid: null,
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
            }),
        );

        expect(String(error)).not.toContain('secret-id-value');
        expect(JSON.stringify(error)).not.toContain('secret-id-value');
    });
});
