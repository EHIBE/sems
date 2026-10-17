import type { FetchLike } from '../http';

export const PROBLEM_BASE = 'https://sems.example/problems';

export type RecordedCall = {
    url: string;
    method: string;
    headers: Headers;
    body: RequestInit['body'];
    signal: AbortSignal | null | undefined;
    credentials: RequestInit['credentials'];
    cache: RequestInit['cache'];
    json(): unknown;
    form(): FormData;
};

export type Responder = (call: RecordedCall) => Response | Promise<Response>;

export type FakeFetch = {
    fetch: FetchLike;
    calls: RecordedCall[];
    last(): RecordedCall;
    respondWith(...responders: Responder[]): void;
};

export function jsonResponse(
    body: unknown,
    status = 200,
    headers: Record<string, string> = {},
): Response {
    return new Response(JSON.stringify(body), {
        status,
        headers: { 'Content-Type': 'application/json', ...headers },
    });
}

export function problemResponse(
    status: number,
    slug: string,
    extra: Record<string, unknown> = {},
    headers: Record<string, string> = {},
): Response {
    return new Response(
        JSON.stringify({
            type: `${PROBLEM_BASE}/${slug}`,
            title: slug,
            status,
            detail: `Detail for ${slug}`,
            ...extra,
        }),
        {
            status,
            headers: { 'Content-Type': 'application/problem+json', ...headers },
        },
    );
}

export function htmlResponse(
    status: number,
    body = '<html>Bad gateway</html>',
): Response {
    return new Response(body, {
        status,
        headers: { 'Content-Type': 'text/html' },
    });
}

export function emptyResponse(status = 204): Response {
    return new Response(null, { status });
}

export function rawResponse(
    body: string,
    status = 200,
    contentType = 'application/json',
): Response {
    return new Response(body, {
        status,
        headers: { 'Content-Type': contentType },
    });
}

export function failingNetwork(): Responder {
    return () => Promise.reject(new TypeError('Failed to fetch'));
}

export function hanging(): Responder {
    return (call) =>
        new Promise<Response>((_resolve, reject) => {
            call.signal?.addEventListener(
                'abort',
                () => {
                    reject(new DOMException('Aborted', 'AbortError'));
                },
                { once: true },
            );
        });
}

export function createFakeFetch(...initial: Responder[]): FakeFetch {
    const queue: Responder[] = [...initial];
    const calls: RecordedCall[] = [];

    const fetch: FetchLike = (input, init) => {
        const call: RecordedCall = {
            url: input,
            method: init.method ?? 'GET',
            headers: new Headers(init.headers),
            body: init.body,
            signal: init.signal,
            credentials: init.credentials,
            cache: init.cache,
            json: () => {
                if (typeof init.body !== 'string') {
                    throw new TypeError('The request body is not JSON text.');
                }

                const parsed: unknown = JSON.parse(init.body);

                return parsed;
            },
            form: () => {
                if (!(init.body instanceof FormData)) {
                    throw new TypeError('The request body is not form data.');
                }

                return init.body;
            },
        };

        calls.push(call);

        const responder = queue.length > 1 ? queue.shift() : queue[0];

        if (responder === undefined) {
            return Promise.reject(new Error('No response was queued.'));
        }

        return Promise.resolve(responder(call));
    };

    return {
        fetch,
        calls,
        last: () => {
            const call = calls.at(-1);

            if (call === undefined) {
                throw new Error('No request was made.');
            }

            return call;
        },
        respondWith: (...responders) => {
            queue.splice(0, queue.length, ...responders);
        },
    };
}
