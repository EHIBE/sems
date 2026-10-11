import type { z } from 'zod';
import {
    NetworkError,
    RequestAbortedError,
    ResponseShapeError,
    isApiFailure,
    type ShapeIssue,
} from './errors';
import { localUnauthenticated, problemFromResponse } from './problem';
import type { TokenProvider } from './token';

export type FetchLike = (input: string, init: RequestInit) => Promise<Response>;

export type RouteLike = {
    url: string;
    method: 'get' | 'post' | 'put' | 'patch' | 'delete';
};

export type CallOptions = {
    idempotencyKey?: string;
    signal?: AbortSignal;
    timeoutMs?: number;
};

export type HttpOptions = {
    tokens: TokenProvider;
    fetch?: FetchLike;
    baseUrl?: string;
    timeoutMs?: number;
    uploadTimeoutMs?: number;
    now?: () => Date;
};

export type RequestSpec = {
    endpoint: string;
    route: RouteLike;
    auth: boolean;
    json?: unknown;
    form?: FormData;
    idempotencyKey?: string;
    acceptStatuses?: readonly number[];
    signal?: AbortSignal;
    timeoutMs?: number;
};

export type Http = {
    json<Schema extends z.ZodType>(
        spec: RequestSpec,
        schema: Schema,
    ): Promise<z.output<Schema>>;
    empty(spec: RequestSpec): Promise<void>;
    blob(spec: RequestSpec): Promise<Blob>;
};

export const DEFAULT_TIMEOUT_MS = 20_000;
export const DEFAULT_UPLOAD_TIMEOUT_MS = 60_000;
export const IDEMPOTENCY_HEADER = 'Idempotency-Key';

const PHOTO_TYPES: ReadonlySet<string> = new Set(['image/jpeg', 'image/webp']);

const defaultFetch: FetchLike = (input, init) => globalThis.fetch(input, init);

function isJsonContentType(value: string | null): boolean {
    return value !== null && /json/i.test(value);
}

function parseJson(text: string): { ok: true; value: unknown } | { ok: false } {
    try {
        const value: unknown = JSON.parse(text);

        return { ok: true, value };
    } catch {
        return { ok: false };
    }
}

async function acceptedBody<Schema extends z.ZodType>(
    response: Response,
    schema: Schema,
): Promise<{ ok: true; value: z.output<Schema> } | { ok: false }> {
    if (!isJsonContentType(response.headers.get('Content-Type'))) {
        return { ok: false };
    }

    const parsed = parseJson(await response.text());

    if (!parsed.ok) {
        return { ok: false };
    }

    const result = schema.safeParse(parsed.value);

    return result.success ? { ok: true, value: result.data } : { ok: false };
}

function issuesOf(error: z.ZodError): ShapeIssue[] {
    return error.issues.map((issue) => ({
        path: issue.path.map(String).join('.'),
        code: issue.code,
        message: issue.message,
    }));
}

export function createHttp(options: HttpOptions): Http {
    const fetchImpl = options.fetch ?? defaultFetch;
    const baseUrl = options.baseUrl ?? '';
    const now = options.now ?? (() => new Date());

    function headersFor(spec: RequestSpec, token: string | null): Headers {
        const headers = new Headers({ Accept: 'application/json' });

        if (token !== null) {
            headers.set('Authorization', `Bearer ${token}`);
        }

        if (spec.json !== undefined) {
            headers.set('Content-Type', 'application/json');
        }

        if (spec.idempotencyKey !== undefined) {
            headers.set(IDEMPOTENCY_HEADER, spec.idempotencyKey);
        }

        return headers;
    }

    function timeoutFor(spec: RequestSpec): number {
        if (spec.timeoutMs !== undefined) {
            return spec.timeoutMs;
        }

        return spec.form === undefined
            ? (options.timeoutMs ?? DEFAULT_TIMEOUT_MS)
            : (options.uploadTimeoutMs ?? DEFAULT_UPLOAD_TIMEOUT_MS);
    }

    async function run<Result>(
        spec: RequestSpec,
        read: (response: Response, token: string | null) => Promise<Result>,
    ): Promise<Result> {
        const token = spec.auth ? options.tokens.get() : null;

        if (spec.auth && (token === null || token === '')) {
            throw localUnauthenticated(spec.endpoint);
        }

        if (spec.signal?.aborted === true) {
            throw new RequestAbortedError(spec.endpoint);
        }

        const controller = new AbortController();
        let timedOut = false;
        const timer = setTimeout(() => {
            timedOut = true;
            controller.abort();
        }, timeoutFor(spec));
        const relayAbort = (): void => {
            controller.abort();
        };

        spec.signal?.addEventListener('abort', relayAbort, { once: true });

        try {
            const response = await fetchImpl(`${baseUrl}${spec.route.url}`, {
                method: spec.route.method.toUpperCase(),
                headers: headersFor(spec, token),
                body: spec.form ?? serialise(spec.json),
                signal: controller.signal,
                credentials: 'omit',
                cache: 'no-store',
            });

            return await read(response, token);
        } catch (error) {
            if (isApiFailure(error)) {
                throw error;
            }

            if (timedOut) {
                throw new NetworkError('timeout', spec.endpoint);
            }

            if (controller.signal.aborted) {
                throw new RequestAbortedError(spec.endpoint);
            }

            throw new NetworkError('network', spec.endpoint);
        } finally {
            clearTimeout(timer);
            spec.signal?.removeEventListener('abort', relayAbort);
        }
    }

    async function failure(
        spec: RequestSpec,
        response: Response,
        token: string | null,
    ): Promise<never> {
        const text = await response.text();
        let body: unknown;

        if (isJsonContentType(response.headers.get('Content-Type'))) {
            const parsed = parseJson(text);

            body = parsed.ok ? parsed.value : undefined;
        }

        if (
            response.status === 401 &&
            token !== null &&
            options.tokens.get() === token
        ) {
            options.tokens.clear();
        }

        throw problemFromResponse({
            status: response.status,
            endpoint: spec.endpoint,
            body,
            retryAfterHeader: response.headers.get('Retry-After'),
            now: now(),
        });
    }

    return {
        json: <Schema extends z.ZodType>(
            spec: RequestSpec,
            schema: Schema,
        ): Promise<z.output<Schema>> =>
            run(spec, async (response, token) => {
                if (!response.ok) {
                    if (
                        spec.acceptStatuses?.includes(response.status) === true
                    ) {
                        const accepted = await acceptedBody(
                            response.clone(),
                            schema,
                        );

                        if (accepted.ok) {
                            return accepted.value;
                        }
                    }

                    return failure(spec, response, token);
                }

                const text = await response.text();
                let value: unknown;

                if (text.trim() !== '') {
                    if (
                        !isJsonContentType(response.headers.get('Content-Type'))
                    ) {
                        throw new ResponseShapeError({
                            reason: 'unexpected-content-type',
                            endpoint: spec.endpoint,
                            status: response.status,
                        });
                    }

                    const parsed = parseJson(text);

                    if (!parsed.ok) {
                        throw new ResponseShapeError({
                            reason: 'malformed-json',
                            endpoint: spec.endpoint,
                            status: response.status,
                        });
                    }

                    value = parsed.value;
                }

                const result = schema.safeParse(value);

                if (!result.success) {
                    throw new ResponseShapeError({
                        reason: value === undefined ? 'empty-body' : 'shape',
                        endpoint: spec.endpoint,
                        status: response.status,
                        issues: issuesOf(result.error),
                    });
                }

                return result.data;
            }),

        empty: (spec) =>
            run(spec, async (response, token) => {
                if (!response.ok) {
                    return failure(spec, response, token);
                }

                if (response.status !== 204) {
                    await response.text();
                }
            }),

        blob: (spec) =>
            run(spec, async (response, token) => {
                if (!response.ok) {
                    return failure(spec, response, token);
                }

                const blob = await response.blob();
                const type =
                    blob.type.split(';')[0]?.trim().toLowerCase() ?? '';

                if (!PHOTO_TYPES.has(type)) {
                    throw new ResponseShapeError({
                        reason: 'unexpected-content-type',
                        endpoint: spec.endpoint,
                        status: response.status,
                    });
                }

                return blob;
            }),
    };
}

function serialise(json: unknown): string | undefined {
    return json === undefined ? undefined : JSON.stringify(json);
}
