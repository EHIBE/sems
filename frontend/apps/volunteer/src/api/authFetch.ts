import type { FetchLike, TokenProvider } from '@trackbase/api-client';

const BEARER = /^Bearer\s+(.+)$/i;

export function bearerTokenOf(headers: HeadersInit | undefined): string | null {
    if (headers === undefined) {
        return null;
    }

    const value = new Headers(headers).get('Authorization');
    const match = value === null ? null : BEARER.exec(value);

    return match === null ? null : (match[1] ?? null);
}

export function withUnauthorizedHook(
    inner: FetchLike,
    tokens: TokenProvider,
    onUnauthorized: () => void,
): FetchLike {
    return async (input, init) => {
        const response = await inner(input, init);

        if (response.status !== 401) {
            return response;
        }

        const sent = bearerTokenOf(init.headers);

        if (sent !== null && tokens.get() === sent) {
            onUnauthorized();
        }

        return response;
    };
}
