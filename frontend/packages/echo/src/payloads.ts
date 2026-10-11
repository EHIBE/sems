import { InvalidPayloadError } from './errors';

export interface NotificationPayload {
    readonly type: string;
    readonly edition: string | null;
    readonly event: string | null;
    readonly category: string | null;
    readonly status: string | null;
    readonly summary: string | null;
    readonly url: string | null;
    readonly occurred_at: string | null;
}

export function acceptAnyPayload(payload: unknown): unknown {
    return payload;
}

function textOrNull(
    source: Record<string, unknown>,
    key: string,
): string | null {
    const value = source[key];

    return typeof value === 'string' ? value : null;
}

export function parseNotificationPayload(
    payload: unknown,
): NotificationPayload {
    if (
        typeof payload !== 'object' ||
        payload === null ||
        Array.isArray(payload)
    ) {
        throw new InvalidPayloadError(
            'A realtime notification must be an object.',
        );
    }

    const source: Record<string, unknown> = { ...payload };
    const type = source.type;

    if (typeof type !== 'string' || type === '') {
        throw new InvalidPayloadError('A realtime notification needs a type.');
    }

    return {
        type,
        edition: textOrNull(source, 'edition'),
        event: textOrNull(source, 'event'),
        category: textOrNull(source, 'category'),
        status: textOrNull(source, 'status'),
        summary: textOrNull(source, 'summary'),
        url: textOrNull(source, 'url'),
        occurred_at: textOrNull(source, 'occurred_at'),
    };
}
