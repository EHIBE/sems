import type { JsonValue } from './json';
import type { SendResult } from './types';

export interface FailureInfo {
    readonly status: number | null;
    readonly title?: string | null;
    readonly detail?: string | null;
    readonly retryAfterSeconds?: number | null;
    readonly details?: JsonValue;
}

export type FailureResult = Exclude<SendResult, { outcome: 'sent' }>;

const MAX_REASON_LENGTH = 300;

const FALLBACK_REASONS: Readonly<Record<number, string>> = {
    400: 'The server could not read this item.',
    403: 'You are not allowed to change this.',
    404: 'This item no longer exists or is no longer assigned to you.',
    409: 'This conflicts with what the server already has.',
    413: 'The photo is too large.',
    415: 'The photo type is not accepted.',
    422: 'The server rejected the data.',
};

const RETRYABLE_CLIENT_STATUSES: readonly number[] = [408, 425, 429];

function reasonFor(failure: FailureInfo, status: number): string {
    const text = [failure.detail, failure.title].find(
        (candidate): candidate is string =>
            typeof candidate === 'string' && candidate.trim() !== '',
    );

    return (
        text?.trim().slice(0, MAX_REASON_LENGTH) ??
        FALLBACK_REASONS[status] ??
        'The server rejected this item.'
    );
}

export function classifyFailure(failure: FailureInfo): FailureResult {
    const { status } = failure;

    if (status === null) {
        return {
            outcome: 'retry',
            reason: 'There is no connection to the server.',
        };
    }

    if (status === 401) {
        return { outcome: 'unauthenticated' };
    }

    if (status >= 500 || RETRYABLE_CLIENT_STATUSES.includes(status)) {
        const retryAfter = failure.retryAfterSeconds;

        return {
            outcome: 'retry',
            reason: `The server asked to try again later (${status}).`,
            ...(typeof retryAfter === 'number'
                ? { retryAfterSeconds: retryAfter }
                : {}),
        };
    }

    return {
        outcome: 'needs_fix',
        reason: reasonFor(failure, status),
        ...(failure.details === undefined ? {} : { details: failure.details }),
    };
}
