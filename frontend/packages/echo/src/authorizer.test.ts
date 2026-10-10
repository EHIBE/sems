import { describe, expect, it, vi } from 'vite-plus/test';
import {
    authorizeChannel,
    authorizer,
    parseChannelAuthorization,
} from './authorizer';
import type { AuthorizerOptions } from './authorizer';
import { ChannelAuthorizationError } from './errors';
import { bodyText, urlOf } from './testing/fetch';

const PARAMS = { socketId: '123.456', channelName: 'private-user.7' };
const ENDPOINT = '/broadcasting/auth';

interface Recorded {
    readonly url: string;
    readonly init: RequestInit;
}

function fakeFetch(respond: (call: Recorded) => Promise<Response> | Response): {
    fetcher: typeof fetch;
    calls: Recorded[];
} {
    const calls: Recorded[] = [];
    const fetcher: typeof fetch = async (input, init) => {
        const call = { url: urlOf(input), init: init ?? {} };
        calls.push(call);

        return respond(call);
    };

    return { fetcher, calls };
}

function json(body: unknown, status = 200): Response {
    return new Response(JSON.stringify(body), {
        status,
        headers: { 'Content-Type': 'application/json' },
    });
}

function options(
    fetcher: typeof fetch,
    extra: Partial<AuthorizerOptions> = {},
): AuthorizerOptions {
    return { endpoint: ENDPOINT, fetcher, ...extra };
}

async function failure(
    promise: Promise<unknown>,
): Promise<ChannelAuthorizationError> {
    try {
        await promise;
    } catch (error) {
        if (error instanceof ChannelAuthorizationError) {
            return error;
        }

        throw error;
    }

    throw new Error('Expected the authorisation to fail.');
}

describe('authorizeChannel', () => {
    it('posts the socket id and channel name with the bearer token and returns the signature', async () => {
        const { fetcher, calls } = fakeFetch(() =>
            json({ auth: 'key:signature' }),
        );

        const result = await authorizeChannel(
            () => 'token-abc',
            PARAMS,
            options(fetcher),
        );

        expect(result).toEqual({ auth: 'key:signature' });
        expect(calls).toHaveLength(1);
        expect(calls[0]?.url).toBe(ENDPOINT);
        expect(calls[0]?.init.method).toBe('POST');
        expect(calls[0]?.init.credentials).toBe('omit');
        expect(calls[0]?.init.headers).toEqual({
            Authorization: 'Bearer token-abc',
            Accept: 'application/json',
            'Content-Type': 'application/json',
        });
        expect(JSON.parse(bodyText(calls[0]?.init))).toEqual({
            socket_id: '123.456',
            channel_name: 'private-user.7',
        });
    });

    it('reads the token again for every request so a new sign-in is used at once', async () => {
        let token: string | null = 'first';
        const { fetcher, calls } = fakeFetch(() => json({ auth: 'a:b' }));
        const getToken = () => token;

        await authorizeChannel(getToken, PARAMS, options(fetcher));
        token = 'second';
        await authorizeChannel(getToken, PARAMS, options(fetcher));

        const headers = calls.map((call) =>
            new Headers(call.init.headers).get('Authorization'),
        );
        expect(headers).toEqual(['Bearer first', 'Bearer second']);
    });

    it('keeps channel_data and shared_secret and drops everything else', async () => {
        const { fetcher } = fakeFetch(() =>
            json({
                auth: 'a:b',
                channel_data: '{"user_id":1}',
                shared_secret: 's',
                extra: 'x',
            }),
        );

        const result = await authorizeChannel(
            () => 't',
            PARAMS,
            options(fetcher),
        );

        expect(result).toEqual({
            auth: 'a:b',
            channel_data: '{"user_id":1}',
            shared_secret: 's',
        });
    });

    it('fails without calling the server when there is no token', async () => {
        const { fetcher, calls } = fakeFetch(() => json({ auth: 'a:b' }));

        const missing = await failure(
            authorizeChannel(() => null, PARAMS, options(fetcher)),
        );
        const empty = await failure(
            authorizeChannel(() => '', PARAMS, options(fetcher)),
        );

        expect(missing.reason).toBe('no-token');
        expect(empty.reason).toBe('no-token');
        expect(calls).toHaveLength(0);
    });

    it('reports a 401 as unauthenticated and tells the app to ask for sign-in', async () => {
        const onUnauthenticated = vi.fn();
        const { fetcher } = fakeFetch(() =>
            json({ title: 'Unauthenticated' }, 401),
        );

        const error = await failure(
            authorizeChannel(
                () => 't',
                PARAMS,
                options(fetcher, { onUnauthenticated }),
            ),
        );

        expect(error).toMatchObject({ reason: 'unauthenticated', status: 401 });
        expect(onUnauthenticated).toHaveBeenCalledTimes(1);
    });

    it('reports a 403 as forbidden without asking for sign-in', async () => {
        const onUnauthenticated = vi.fn();
        const { fetcher } = fakeFetch(() => json({ title: 'Forbidden' }, 403));

        const error = await failure(
            authorizeChannel(
                () => 't',
                PARAMS,
                options(fetcher, { onUnauthenticated }),
            ),
        );

        expect(error).toMatchObject({ reason: 'forbidden', status: 403 });
        expect(onUnauthenticated).not.toHaveBeenCalled();
    });

    it('reports other statuses as rejected', async () => {
        const { fetcher } = fakeFetch(() => json({}, 500));

        const error = await failure(
            authorizeChannel(() => 't', PARAMS, options(fetcher)),
        );

        expect(error).toMatchObject({ reason: 'rejected', status: 500 });
    });

    it('reports a network failure and keeps the cause', async () => {
        const cause = new TypeError('Failed to fetch');
        const { fetcher } = fakeFetch(() => Promise.reject(cause));

        const error = await failure(
            authorizeChannel(() => 't', PARAMS, options(fetcher)),
        );

        expect(error.reason).toBe('network');
        expect(error.cause).toBe(cause);
    });

    it('reports a body that is not JSON or has no signature as malformed', async () => {
        const html = fakeFetch(
            () => new Response('<html></html>', { status: 200 }),
        );
        const empty = fakeFetch(() => json({ auth: '' }));
        const wrongType = fakeFetch(() => json({ auth: 5 }));
        const list = fakeFetch(() => json([1]));

        for (const { fetcher } of [html, empty, wrongType, list]) {
            const error = await failure(
                authorizeChannel(() => 't', PARAMS, options(fetcher)),
            );
            expect(error.reason).toBe('malformed');
        }
    });

    it('times out a request that never answers', async () => {
        vi.useFakeTimers();
        const { fetcher } = fakeFetch(
            (call) =>
                new Promise<Response>((_resolve, reject) => {
                    call.init.signal?.addEventListener('abort', () => {
                        reject(new DOMException('Aborted', 'AbortError'));
                    });
                }),
        );

        const pending = failure(
            authorizeChannel(
                () => 't',
                PARAMS,
                options(fetcher, { timeoutMs: 5000 }),
            ),
        );
        await vi.advanceTimersByTimeAsync(5000);
        const error = await pending;
        vi.useRealTimers();

        expect(error.reason).toBe('timeout');
    });

    it('never puts the token in an error message', async () => {
        const secret = 'super-secret-token-value';
        const responses = [
            fakeFetch(() => json({}, 401)),
            fakeFetch(() => json({}, 403)),
            fakeFetch(() => json({}, 500)),
            fakeFetch(() => Promise.reject(new TypeError('Failed to fetch'))),
            fakeFetch(() => new Response('nope')),
        ];

        for (const { fetcher } of responses) {
            const error = await failure(
                authorizeChannel(() => secret, PARAMS, options(fetcher)),
            );
            expect(error.message).not.toContain(secret);
            expect(String(error.cause)).not.toContain(secret);
        }
    });
});

describe('authorizer (Pusher handler)', () => {
    it('calls back with the signature on success', async () => {
        const { fetcher } = fakeFetch(() => json({ auth: 'k:s' }));
        const handler = authorizer(() => 't', options(fetcher));

        const outcome = await new Promise<{
            error: Error | null;
            data: unknown;
        }>((resolve) => {
            handler(PARAMS, (error, data) => {
                resolve({ error, data });
            });
        });

        expect(outcome).toEqual({ error: null, data: { auth: 'k:s' } });
    });

    it('calls back with an error and no data on failure', async () => {
        const { fetcher } = fakeFetch(() => json({}, 403));
        const handler = authorizer(() => 't', options(fetcher));

        const outcome = await new Promise<{
            error: Error | null;
            data: unknown;
        }>((resolve) => {
            handler(PARAMS, (error, data) => {
                resolve({ error, data });
            });
        });

        expect(outcome.data).toBeNull();
        expect(outcome.error).toBeInstanceOf(ChannelAuthorizationError);
    });
});

describe('parseChannelAuthorization', () => {
    it('accepts a signature and rejects anything else', () => {
        expect(parseChannelAuthorization({ auth: 'a:b' })).toEqual({
            auth: 'a:b',
        });
        expect(parseChannelAuthorization(null)).toBeNull();
        expect(parseChannelAuthorization('a:b')).toBeNull();
        expect(parseChannelAuthorization({})).toBeNull();
    });
});
