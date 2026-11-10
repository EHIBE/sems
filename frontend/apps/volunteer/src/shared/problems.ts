import { tabulator } from './branding';
import { CacheMissError } from '@sems/offline-queue';
import {
    EDIT_WINDOW_CLOSED,
    isNetworkError,
    isProblemError,
    isRequestAborted,
    PASSWORD_CHANGE_REQUIRED,
    PayloadBuildError,
    ProblemError,
    ResponseShapeError,
    type FieldErrors,
} from '@sems/api-client';
import { formatDuration } from './format';

export type FailureKind =
    | 'offline'
    | 'not-cached'
    | 'unauthenticated'
    | 'forbidden'
    | 'edit-window'
    | 'password-change'
    | 'not-found'
    | 'conflict'
    | 'validation'
    | 'rate-limited'
    | 'too-large'
    | 'unsupported'
    | 'server'
    | 'shape'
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

function rateLimitedMessage(seconds: number | null): string {
    return seconds === null
        ? 'Too many attempts. Wait a moment and try again.'
        : `Too many attempts. Try again in ${formatDuration(seconds * 1000)}.`;
}

function describeProblem(error: ProblemError): Failure {
    const retryAfterSeconds = error.retryAfterSeconds;

    if (error.status === 403 && error.detail === PASSWORD_CHANGE_REQUIRED) {
        return failure(
            'password-change',
            'You must change your password before you can continue.',
        );
    }

    if (error.status === 403 && error.detail === EDIT_WINDOW_CLOSED) {
        return failure(
            'edit-window',
            `The edit window has closed. Ask ${tabulator()} to correct the result.`,
        );
    }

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
                'This event or result is not available to you any more.',
            );
        case 409:
            return failure(
                'conflict',
                error.detail === ''
                    ? 'This conflicts with what the server already has.'
                    : safeServerText(error.detail),
            );
        case 413:
            return failure('too-large', 'The photo is larger than 1.5 MB.');
        case 415:
            return failure(
                'unsupported',
                'Only JPEG and WebP photos are accepted.',
            );
        case 422:
            return failure(
                'validation',
                firstFieldError(error.errors) ??
                    'The server could not accept the data. Check it and try again.',
                { fieldErrors: error.errors },
            );
        case 429:
            return failure(
                'rate-limited',
                rateLimitedMessage(retryAfterSeconds),
                {
                    retryAfterSeconds,
                },
            );
        default:
            return error.status >= 500
                ? failure(
                      'server',
                      'The server had a problem. Your work is safe on this device.',
                      { retryAfterSeconds },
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
