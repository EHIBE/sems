import {
    isNetworkError,
    isProblemError,
    isRequestAborted,
    PayloadBuildError,
    ProblemError,
    ResponseShapeError,
    type FieldErrors,
} from '@trackbase/api-client';
import { CacheMissError } from '@trackbase/offline-queue';
import { UnusableRoundError } from '../features/rounds/model';
import { formatDuration } from './format';

export type FailureKind =
    | 'offline'
    | 'not-cached'
    | 'unauthenticated'
    | 'forbidden'
    | 'not-found'
    | 'round-locked'
    | 'validation'
    | 'rate-limited'
    | 'server'
    | 'shape'
    | 'unusable'
    | 'aborted'
    | 'invalid-request'
    | 'unknown';

export interface Failure {
    readonly kind: FailureKind;
    readonly message: string;
    readonly retryAfterSeconds: number | null;
    readonly fieldErrors: FieldErrors;
}

const MAX_SERVER_TEXT = 300;

export function safeServerText(text: string): string {
    return Array.from(text.trim()).slice(0, MAX_SERVER_TEXT).join('');
}

export function firstFieldError(errors: FieldErrors): string | null {
    for (const messages of Object.values(errors)) {
        const first = messages[0];

        if (first !== undefined && first.trim() !== '') {
            return safeServerText(first);
        }
    }

    return null;
}

function failure(
    kind: FailureKind,
    message: string,
    extra: Partial<Pick<Failure, 'retryAfterSeconds' | 'fieldErrors'>> = {},
): Failure {
    return {
        kind,
        message,
        retryAfterSeconds: extra.retryAfterSeconds ?? null,
        fieldErrors: extra.fieldErrors ?? {},
    };
}

export function rateLimitedMessage(seconds: number | null): string {
    return seconds === null
        ? 'Too many attempts. Wait a moment and try again.'
        : `Too many attempts. Try again in ${formatDuration(seconds * 1000)}.`;
}

function describeProblem(error: ProblemError): Failure {
    switch (error.status) {
        case 401:
            return failure(
                'unauthenticated',
                'Your session has ended. Sign in again to continue.',
            );
        case 403:
            return failure('forbidden', 'You are not allowed to do that.');
        case 404:
            return failure(
                'not-found',
                'This round is not available to you any more.',
            );
        case 409:
            return failure(
                'round-locked',
                'This round is locked. Ask COA to unlock it if you must change it.',
            );
        case 422:
            return failure(
                'validation',
                firstFieldError(error.errors) ??
                    'The server could not accept the scores. Check them and try again.',
                { fieldErrors: error.errors },
            );
        case 429:
            return failure(
                'rate-limited',
                rateLimitedMessage(error.retryAfterSeconds),
                { retryAfterSeconds: error.retryAfterSeconds },
            );
        default:
            return error.status >= 500
                ? failure(
                      'server',
                      'The server had a problem. Your scores are safe on this device.',
                      { retryAfterSeconds: error.retryAfterSeconds },
                  )
                : failure('unknown', 'Something went wrong. Try again.');
    }
}

export function describeFailure(error: unknown): Failure {
    if (isProblemError(error)) {
        return describeProblem(error);
    }

    if (isNetworkError(error)) {
        return failure(
            'offline',
            error.kind === 'timeout'
                ? 'The server took too long to answer.'
                : 'You are offline or the server cannot be reached.',
        );
    }

    if (error instanceof CacheMissError) {
        return failure(
            'not-cached',
            'Nothing is saved on this device for this screen yet. Connect once to load it.',
        );
    }

    if (error instanceof UnusableRoundError) {
        return failure(
            'unusable',
            'The scoring setup of this round is incomplete. Tell the event staff.',
        );
    }

    if (isRequestAborted(error)) {
        return failure('aborted', 'The request was cancelled.');
    }

    if (error instanceof ResponseShapeError) {
        return failure(
            'shape',
            'The server sent an answer this app does not understand.',
        );
    }

    if (error instanceof PayloadBuildError) {
        return failure('invalid-request', safeServerText(error.message));
    }

    return failure('unknown', 'Something went wrong. Try again.');
}
