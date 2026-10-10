import type {
    ChannelAuthorizationCallback,
    ChannelAuthorizationHandler,
} from 'pusher-js';
import { ChannelAuthorizationError } from './errors';

export type TokenGetter = () => string | null;

export interface ChannelAuthorizationParams {
    readonly socketId: string;
    readonly channelName: string;
}

export interface ChannelAuthorization {
    readonly auth: string;
    readonly channel_data?: string;
    readonly shared_secret?: string;
}

export interface AuthorizerOptions {
    readonly endpoint: string;
    readonly fetcher?: typeof fetch;
    readonly timeoutMs?: number;
    readonly onUnauthenticated?: () => void;
}

export const DEFAULT_AUTH_TIMEOUT_MS = 10_000;

function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

export function parseChannelAuthorization(
    value: unknown,
): ChannelAuthorization | null {
    if (
        !isRecord(value) ||
        typeof value.auth !== 'string' ||
        value.auth === ''
    ) {
        return null;
    }

    return {
        auth: value.auth,
        ...(typeof value.channel_data === 'string'
            ? { channel_data: value.channel_data }
            : {}),
        ...(typeof value.shared_secret === 'string'
            ? { shared_secret: value.shared_secret }
            : {}),
    };
}

async function readBody(response: Response): Promise<unknown> {
    try {
        return await response.json();
    } catch (cause) {
        throw new ChannelAuthorizationError(
            'malformed',
            'The channel authorisation response was not valid JSON.',
            response.status,
            { cause },
        );
    }
}

async function request(
    token: string,
    params: ChannelAuthorizationParams,
    options: AuthorizerOptions,
): Promise<Response> {
    const fetcher = options.fetcher ?? fetch;
    const controller = new AbortController();
    const timeoutMs = options.timeoutMs ?? DEFAULT_AUTH_TIMEOUT_MS;
    const timer = setTimeout(() => {
        controller.abort();
    }, timeoutMs);

    try {
        return await fetcher(options.endpoint, {
            method: 'POST',
            credentials: 'omit',
            signal: controller.signal,
            headers: {
                Authorization: `Bearer ${token}`,
                Accept: 'application/json',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                socket_id: params.socketId,
                channel_name: params.channelName,
            }),
        });
    } catch (cause) {
        if (controller.signal.aborted) {
            throw new ChannelAuthorizationError(
                'timeout',
                'The channel authorisation request timed out.',
                null,
                { cause },
            );
        }

        throw new ChannelAuthorizationError(
            'network',
            'The channel authorisation request could not be sent.',
            null,
            { cause },
        );
    } finally {
        clearTimeout(timer);
    }
}

function failureFor(response: Response): ChannelAuthorizationError {
    switch (response.status) {
        case 401:
            return new ChannelAuthorizationError(
                'unauthenticated',
                'The session has expired. Sign in again.',
                401,
            );
        case 403:
            return new ChannelAuthorizationError(
                'forbidden',
                'This account may not listen to that channel.',
                403,
            );
        default:
            return new ChannelAuthorizationError(
                'rejected',
                `The channel authorisation was refused with status ${response.status}.`,
                response.status,
            );
    }
}

export async function authorizeChannel(
    getToken: TokenGetter,
    params: ChannelAuthorizationParams,
    options: AuthorizerOptions,
): Promise<ChannelAuthorization> {
    const token = getToken();

    if (token === null || token === '') {
        throw new ChannelAuthorizationError(
            'no-token',
            'No access token is available.',
        );
    }

    const response = await request(token, params, options);

    if (!response.ok) {
        const failure = failureFor(response);

        if (failure.reason === 'unauthenticated') {
            options.onUnauthenticated?.();
        }

        throw failure;
    }

    const authorization = parseChannelAuthorization(await readBody(response));

    if (authorization === null) {
        throw new ChannelAuthorizationError(
            'malformed',
            'The channel authorisation response had no signature.',
            response.status,
        );
    }

    return authorization;
}

export function authorizer(
    getToken: TokenGetter,
    options: AuthorizerOptions,
): ChannelAuthorizationHandler {
    return (
        params: ChannelAuthorizationParams,
        callback: ChannelAuthorizationCallback,
    ): void => {
        authorizeChannel(getToken, params, options).then(
            (authorization) => {
                callback(null, authorization);
            },
            (error: unknown) => {
                callback(
                    error instanceof Error
                        ? error
                        : new Error('The channel authorisation failed.'),
                    null,
                );
            },
        );
    };
}
