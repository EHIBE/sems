import { versionStateSchema, type VersionState } from './schemas/common';

export const PROBLEM_SLUGS = [
    'unauthenticated',
    'forbidden',
    'version-conflict',
    'idempotency-key-reused',
    'validation-failed',
    'round-locked',
    'not-found',
    'rate-limited',
    'payload-too-large',
    'unsupported-media-type',
    'server-error',
] as const;

export type ProblemSlug = (typeof PROBLEM_SLUGS)[number];

export type FieldErrors = Readonly<Record<string, readonly string[]>>;

export type ProblemInit = {
    type: string;
    title: string;
    status: number;
    detail: string;
    endpoint: string;
    errors?: FieldErrors;
    extensions?: Readonly<Record<string, unknown>>;
    retryAfterSeconds?: number | null;
};

export type ShapeIssue = {
    path: string;
    code: string;
    message: string;
};

export type ShapeFailure =
    | 'shape'
    | 'malformed-json'
    | 'unexpected-content-type'
    | 'empty-body';

export type NetworkFailure = 'timeout' | 'network';

export const EDIT_WINDOW_CLOSED = 'edit-window-closed';
export const PASSWORD_CHANGE_REQUIRED = 'password-change-required';
export const SIGN_IN_WINDOW_CLOSED = 'sign-in-window-closed';

const RETRYABLE_STATUSES: ReadonlySet<number> = new Set([
    408, 425, 429, 500, 502, 503, 504,
]);

export function problemSlugOf(type: string): ProblemSlug | null {
    const last = type.split('/').pop() ?? '';

    return PROBLEM_SLUGS.find((slug) => slug === last) ?? null;
}

export function problemSlugForStatus(status: number): ProblemSlug | null {
    switch (status) {
        case 401:
            return 'unauthenticated';
        case 403:
            return 'forbidden';
        case 404:
            return 'not-found';
        case 413:
            return 'payload-too-large';
        case 415:
            return 'unsupported-media-type';
        case 422:
            return 'validation-failed';
        case 429:
            return 'rate-limited';
        default:
            return status >= 500 ? 'server-error' : null;
    }
}

function retryableFlag(
    extensions: Readonly<Record<string, unknown>>,
): boolean | null {
    const flag = extensions['retryable'];

    return typeof flag === 'boolean' ? flag : null;
}

export class ProblemError extends Error {
    readonly type: string;
    readonly title: string;
    readonly status: number;
    readonly detail: string;
    readonly endpoint: string;
    readonly errors: FieldErrors;
    readonly extensions: Readonly<Record<string, unknown>>;
    readonly retryAfterSeconds: number | null;
    readonly retryable: boolean | null;
    readonly slug: ProblemSlug | null;

    constructor(init: ProblemInit) {
        super(init.detail === '' ? init.title : init.detail);
        this.name = 'ProblemError';
        this.type = init.type;
        this.title = init.title;
        this.status = init.status;
        this.detail = init.detail;
        this.endpoint = init.endpoint;
        this.errors = init.errors ?? {};
        this.extensions = init.extensions ?? {};
        this.retryAfterSeconds = init.retryAfterSeconds ?? null;
        this.retryable = retryableFlag(this.extensions);
        this.slug =
            problemSlugOf(init.type) ?? problemSlugForStatus(init.status);
    }

    toJSON(): Record<string, unknown> {
        return {
            name: this.name,
            type: this.type,
            title: this.title,
            status: this.status,
            detail: this.detail,
            endpoint: this.endpoint,
            errors: this.errors,
            extensions: this.extensions,
            retryAfterSeconds: this.retryAfterSeconds,
            retryable: this.retryable,
        };
    }
}

export class NetworkError extends Error {
    readonly kind: NetworkFailure;
    readonly endpoint: string;

    constructor(kind: NetworkFailure, endpoint: string) {
        super(
            kind === 'timeout'
                ? 'The request timed out.'
                : 'The network request failed.',
        );
        this.name = 'NetworkError';
        this.kind = kind;
        this.endpoint = endpoint;
    }
}

export class RequestAbortedError extends Error {
    readonly endpoint: string;

    constructor(endpoint: string) {
        super('The request was aborted.');
        this.name = 'RequestAbortedError';
        this.endpoint = endpoint;
    }
}

export class ResponseShapeError extends Error {
    readonly reason: ShapeFailure;
    readonly endpoint: string;
    readonly status: number;
    readonly issues: readonly ShapeIssue[];

    constructor(init: {
        reason: ShapeFailure;
        endpoint: string;
        status: number;
        issues?: readonly ShapeIssue[];
    }) {
        const first = init.issues?.[0];

        super(
            first === undefined
                ? `Unexpected response from ${init.endpoint} (${init.reason}).`
                : `Unexpected response from ${init.endpoint}: ${first.path} ${first.message}`,
        );
        this.name = 'ResponseShapeError';
        this.reason = init.reason;
        this.endpoint = init.endpoint;
        this.status = init.status;
        this.issues = init.issues ?? [];
    }
}

export class PayloadBuildError extends Error {
    readonly field: string;

    constructor(field: string, message: string) {
        super(field === '' ? message : `${field}: ${message}`);
        this.name = 'PayloadBuildError';
        this.field = field;
    }
}

export type ApiFailure =
    | ProblemError
    | NetworkError
    | RequestAbortedError
    | ResponseShapeError
    | PayloadBuildError;

export function isApiFailure(error: unknown): error is ApiFailure {
    return (
        error instanceof ProblemError ||
        error instanceof NetworkError ||
        error instanceof RequestAbortedError ||
        error instanceof ResponseShapeError ||
        error instanceof PayloadBuildError
    );
}

export function isProblemError(error: unknown): error is ProblemError {
    return error instanceof ProblemError;
}

export function isNetworkError(error: unknown): error is NetworkError {
    return error instanceof NetworkError;
}

export function isRequestAborted(error: unknown): error is RequestAbortedError {
    return error instanceof RequestAbortedError;
}

export function isUnauthenticated(error: unknown): error is ProblemError {
    return error instanceof ProblemError && error.status === 401;
}

export function isForbidden(error: unknown): error is ProblemError {
    return error instanceof ProblemError && error.status === 403;
}

export function isNotFound(error: unknown): error is ProblemError {
    return error instanceof ProblemError && error.status === 404;
}

export function isVersionConflict(error: unknown): error is ProblemError {
    return (
        error instanceof ProblemError &&
        error.status === 409 &&
        error.slug !== 'round-locked'
    );
}

export function isRoundLocked(error: unknown): error is ProblemError {
    return (
        error instanceof ProblemError &&
        error.status === 409 &&
        error.slug === 'round-locked'
    );
}

export function isValidationFailed(error: unknown): error is ProblemError {
    return (
        error instanceof ProblemError &&
        error.status === 422 &&
        error.slug !== 'idempotency-key-reused'
    );
}

export function isIdempotencyKeyReused(error: unknown): error is ProblemError {
    return (
        error instanceof ProblemError &&
        error.status === 422 &&
        error.slug === 'idempotency-key-reused'
    );
}

export function isRateLimited(error: unknown): error is ProblemError {
    return error instanceof ProblemError && error.status === 429;
}

export function isPayloadTooLarge(error: unknown): error is ProblemError {
    return error instanceof ProblemError && error.status === 413;
}

export function isUnsupportedMediaType(error: unknown): error is ProblemError {
    return error instanceof ProblemError && error.status === 415;
}

export function isEditWindowClosed(error: unknown): error is ProblemError {
    return (
        error instanceof ProblemError &&
        error.status === 403 &&
        error.detail === EDIT_WINDOW_CLOSED
    );
}

export function isSignInWindowClosed(error: unknown): error is ProblemError {
    return (
        error instanceof ProblemError &&
        error.status === 403 &&
        error.detail === SIGN_IN_WINDOW_CLOSED
    );
}

export function isPasswordChangeRequired(
    error: unknown,
): error is ProblemError {
    return (
        error instanceof ProblemError &&
        error.status === 403 &&
        error.detail === PASSWORD_CHANGE_REQUIRED
    );
}

export function isRetryable(error: unknown): boolean {
    if (error instanceof NetworkError) {
        return true;
    }

    if (!(error instanceof ProblemError)) {
        return false;
    }

    if (error.status === 409) {
        return error.retryable === true;
    }

    return RETRYABLE_STATUSES.has(error.status);
}

export function retryAfterSecondsOf(error: unknown): number | null {
    return error instanceof ProblemError ? error.retryAfterSeconds : null;
}

export type VersionConflictCurrent = {
    versionNumber: number;
    state: VersionState;
};

export function versionConflictCurrent(
    error: unknown,
): VersionConflictCurrent | null {
    if (!(error instanceof ProblemError)) {
        return null;
    }

    const current = error.extensions['current'];

    if (typeof current !== 'object' || current === null) {
        return null;
    }

    const versionNumber: unknown = Reflect.get(current, 'version_number');
    const state = versionStateSchema.safeParse(Reflect.get(current, 'state'));

    if (
        typeof versionNumber !== 'number' ||
        !Number.isInteger(versionNumber) ||
        !state.success
    ) {
        return null;
    }

    return { versionNumber, state: state.data };
}

export function roundLockedRevision(error: unknown): number | null {
    if (!isRoundLocked(error)) {
        return null;
    }

    const revision = error.extensions['revision'];

    return typeof revision === 'number' && Number.isInteger(revision)
        ? revision
        : null;
}

export function fieldErrorsOf(error: unknown): FieldErrors {
    return error instanceof ProblemError ? error.errors : {};
}
