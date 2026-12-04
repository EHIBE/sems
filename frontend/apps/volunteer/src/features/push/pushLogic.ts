export interface PushNotice {
    readonly title: string;
    readonly body: string;
    readonly url: string;
}

const TITLE_LIMIT = 80;
const BODY_LIMIT = 200;

function text(source: object, key: string, limit: number): string | null {
    const value: unknown = Reflect.get(source, key);

    if (typeof value !== 'string' || value.trim() === '') {
        return null;
    }

    return value.trim().slice(0, limit);
}

export function sameOriginUrl(
    value: string,
    origin: string,
    fallback: string,
): string {
    try {
        const url = new URL(value, origin);

        return url.origin === origin ? url.href : fallback;
    } catch {
        return fallback;
    }
}

export function parsePushNotice(
    data: unknown,
    origin: string,
    fallbackPath: string,
): PushNotice | null {
    if (typeof data !== 'object' || data === null) {
        return null;
    }

    const title = text(data, 'title', TITLE_LIMIT);
    const body = text(data, 'body', BODY_LIMIT);
    const rawUrl = text(data, 'url', 2048);

    if (title === null || body === null) {
        return null;
    }

    const fallback = new URL(fallbackPath, origin).href;

    return {
        title,
        body,
        url:
            rawUrl === null
                ? fallback
                : sameOriginUrl(rawUrl, origin, fallback),
    };
}

export function noticeForPush(
    data: unknown,
    origin: string,
    fallbackPath: string,
): PushNotice {
    return (
        parsePushNotice(data, origin, fallbackPath) ?? {
            title: 'SEMS',
            body: 'You have a new notice.',
            url: new URL(fallbackPath, origin).href,
        }
    );
}

export function clickTarget(
    data: unknown,
    origin: string,
    fallbackPath: string,
): string {
    const fallback = new URL(fallbackPath, origin).href;
    const url: unknown =
        typeof data === 'object' && data !== null
            ? Reflect.get(data, 'url')
            : null;

    return typeof url === 'string'
        ? sameOriginUrl(url, origin, fallback)
        : fallback;
}

export function urlBase64ToBytes(value: string): Uint8Array<ArrayBuffer> {
    const padded = value.padEnd(Math.ceil(value.length / 4) * 4, '=');
    const binary = atob(padded.replaceAll('-', '+').replaceAll('_', '/'));
    const bytes = new Uint8Array(new ArrayBuffer(binary.length));

    for (let index = 0; index < binary.length; index += 1) {
        bytes[index] = binary.charCodeAt(index);
    }

    return bytes;
}
