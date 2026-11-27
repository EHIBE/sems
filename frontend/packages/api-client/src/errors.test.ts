import { describe, expect, it } from 'vite-plus/test';
import {
    NetworkError,
    PayloadBuildError,
    ProblemError,
    RequestAbortedError,
    ResponseShapeError,
    fieldErrorsOf,
    isApiFailure,
    isEditWindowClosed,
    isForbidden,
    isIdempotencyKeyReused,
    isNotFound,
    isPasswordChangeRequired,
    isPayloadTooLarge,
    isRateLimited,
    isRetryable,
    isRoundLocked,
    isSignInWindowClosed,
    isUnauthenticated,
    isUnsupportedMediaType,
    isValidationFailed,
    isVersionConflict,
    problemSlugOf,
    retryAfterSecondsOf,
    roundLockedRevision,
    versionConflictCurrent,
} from './errors';
import { PROBLEM_BASE } from './testing/fakeFetch';

function problem(
    status: number,
    slug: string,
    extra: Partial<ConstructorParameters<typeof ProblemError>[0]> = {},
): ProblemError {
    return new ProblemError({
        type: `${PROBLEM_BASE}/${slug}`,
        title: slug,
        status,
        detail: `Detail for ${slug}`,
        endpoint: 'test',
        ...extra,
    });
}

describe('ProblemError', () => {
    it('carries the problem document members', () => {
        const error = problem(422, 'validation-failed', {
            errors: { 'entries.1.rank': ['Ranks must be a valid ordering.'] },
            extensions: { request_id: 'abc' },
        });

        expect(error).toBeInstanceOf(Error);
        expect(error.name).toBe('ProblemError');
        expect(error.type).toBe(`${PROBLEM_BASE}/validation-failed`);
        expect(error.title).toBe('validation-failed');
        expect(error.status).toBe(422);
        expect(error.detail).toBe('Detail for validation-failed');
        expect(error.message).toBe('Detail for validation-failed');
        expect(error.errors).toEqual({
            'entries.1.rank': ['Ranks must be a valid ordering.'],
        });
        expect(error.extensions).toEqual({ request_id: 'abc' });
        expect(error.slug).toBe('validation-failed');
    });

    it('falls back to the title for the message when the detail is empty', () => {
        expect(problem(500, 'server-error', { detail: '' }).message).toBe(
            'server-error',
        );
    });

    it('defaults errors, extensions and retry-after', () => {
        const error = problem(404, 'not-found');

        expect(error.errors).toEqual({});
        expect(error.extensions).toEqual({});
        expect(error.retryAfterSeconds).toBeNull();
    });

    it('derives the slug from the status for a document without a known type', () => {
        const error = new ProblemError({
            type: 'about:blank',
            title: 'Bad gateway',
            status: 502,
            detail: '',
            endpoint: 'test',
        });

        expect(error.slug).toBe('server-error');
        expect(
            new ProblemError({
                type: 'about:blank',
                title: 'Teapot',
                status: 418,
                detail: '',
                endpoint: 'test',
            }).slug,
        ).toBeNull();
    });

    it('reads the slug whatever the base URL of the type is', () => {
        expect(problemSlugOf('https://other.example/p/version-conflict')).toBe(
            'version-conflict',
        );
        expect(problemSlugOf('urn:something')).toBeNull();
    });

    it('serialises to plain data', () => {
        const json = problem(429, 'rate-limited', {
            retryAfterSeconds: 30,
        }).toJSON();

        expect(json['status']).toBe(429);
        expect(json['retryAfterSeconds']).toBe(30);
        expect(json['endpoint']).toBe('test');
    });
});

describe('classification helpers', () => {
    it('recognises each problem type by status and slug', () => {
        expect(isUnauthenticated(problem(401, 'unauthenticated'))).toBe(true);
        expect(isForbidden(problem(403, 'forbidden'))).toBe(true);
        expect(isNotFound(problem(404, 'not-found'))).toBe(true);
        expect(isVersionConflict(problem(409, 'version-conflict'))).toBe(true);
        expect(isRoundLocked(problem(409, 'round-locked'))).toBe(true);
        expect(isValidationFailed(problem(422, 'validation-failed'))).toBe(
            true,
        );
        expect(
            isIdempotencyKeyReused(problem(422, 'idempotency-key-reused')),
        ).toBe(true);
        expect(isRateLimited(problem(429, 'rate-limited'))).toBe(true);
        expect(isPayloadTooLarge(problem(413, 'payload-too-large'))).toBe(true);
        expect(
            isUnsupportedMediaType(problem(415, 'unsupported-media-type')),
        ).toBe(true);
    });

    it('keeps the two 409 and the two 422 problems apart', () => {
        expect(isVersionConflict(problem(409, 'round-locked'))).toBe(false);
        expect(isRoundLocked(problem(409, 'version-conflict'))).toBe(false);
        expect(isValidationFailed(problem(422, 'idempotency-key-reused'))).toBe(
            false,
        );
        expect(isIdempotencyKeyReused(problem(422, 'validation-failed'))).toBe(
            false,
        );
    });

    it('never matches a value that is not a ProblemError', () => {
        const values: unknown[] = [
            null,
            undefined,
            'unauthenticated',
            { status: 401 },
            new Error('x'),
            new NetworkError('network', 'test'),
        ];

        for (const value of values) {
            expect(isUnauthenticated(value)).toBe(false);
            expect(isVersionConflict(value)).toBe(false);
            expect(isValidationFailed(value)).toBe(false);
            expect(isRateLimited(value)).toBe(false);
            expect(retryAfterSecondsOf(value)).toBeNull();
            expect(fieldErrorsOf(value)).toEqual({});
            expect(versionConflictCurrent(value)).toBeNull();
        }
    });

    it('recognises the documented 403 reasons', () => {
        expect(
            isEditWindowClosed(
                problem(403, 'forbidden', { detail: 'edit-window-closed' }),
            ),
        ).toBe(true);
        expect(
            isPasswordChangeRequired(
                problem(403, 'forbidden', {
                    detail: 'password-change-required',
                }),
            ),
        ).toBe(true);
        expect(
            isSignInWindowClosed(
                problem(403, 'forbidden', { detail: 'sign-in-window-closed' }),
            ),
        ).toBe(true);
        expect(isEditWindowClosed(problem(403, 'forbidden'))).toBe(false);
        expect(isSignInWindowClosed(problem(403, 'forbidden'))).toBe(false);
        expect(isPasswordChangeRequired(problem(403, 'forbidden'))).toBe(false);
    });

    it('lists the four failure classes as api failures', () => {
        expect(isApiFailure(problem(500, 'server-error'))).toBe(true);
        expect(isApiFailure(new NetworkError('timeout', 'test'))).toBe(true);
        expect(isApiFailure(new RequestAbortedError('test'))).toBe(true);
        expect(
            isApiFailure(
                new ResponseShapeError({
                    reason: 'shape',
                    endpoint: 'test',
                    status: 200,
                }),
            ),
        ).toBe(true);
        expect(isApiFailure(new PayloadBuildError('field', 'bad'))).toBe(true);
        expect(isApiFailure(new Error('other'))).toBe(false);
    });
});

describe('isRetryable', () => {
    it.each([
        [408, true],
        [425, true],
        [429, true],
        [500, true],
        [502, true],
        [503, true],
        [504, true],
        [400, false],
        [401, false],
        [403, false],
        [404, false],
        [409, false],
        [413, false],
        [415, false],
        [422, false],
    ])('status %i -> %s', (status, expected) => {
        expect(isRetryable(problem(status, 'server-error'))).toBe(expected);
    });

    it('retries a network failure and a timeout', () => {
        expect(isRetryable(new NetworkError('network', 'test'))).toBe(true);
        expect(isRetryable(new NetworkError('timeout', 'test'))).toBe(true);
    });

    it('does not retry an abort, a bad shape, a bad payload or a foreign error', () => {
        expect(isRetryable(new RequestAbortedError('test'))).toBe(false);
        expect(
            isRetryable(
                new ResponseShapeError({
                    reason: 'shape',
                    endpoint: 'test',
                    status: 200,
                }),
            ),
        ).toBe(false);
        expect(isRetryable(new PayloadBuildError('f', 'bad'))).toBe(false);
        expect(isRetryable(new Error('other'))).toBe(false);
        expect(isRetryable(null)).toBe(false);
    });
});

describe('the retryable flag', () => {
    it.each([[true], [false]])('honours retryable=%s on a 409', (flag) => {
        const error = problem(409, 'version-conflict', {
            extensions: { retryable: flag },
        });

        expect(error.retryable).toBe(flag);
        expect(isRetryable(error)).toBe(flag);
    });

    it('does not retry a 409 without the flag or with a flag that is not a boolean', () => {
        expect(isRetryable(problem(409, 'version-conflict'))).toBe(false);
        expect(
            isRetryable(
                problem(409, 'version-conflict', {
                    extensions: { retryable: 'yes' },
                }),
            ),
        ).toBe(false);
        expect(problem(409, 'version-conflict').retryable).toBeNull();
        expect(
            problem(409, 'version-conflict', { extensions: { retryable: 1 } })
                .retryable,
        ).toBeNull();
    });

    it('leaves the other statuses to the status table', () => {
        expect(
            isRetryable(
                problem(503, 'server-error', {
                    extensions: { retryable: false },
                }),
            ),
        ).toBe(true);
        expect(
            isRetryable(
                problem(422, 'validation-failed', {
                    extensions: { retryable: true },
                }),
            ),
        ).toBe(false);
    });

    it('is part of the JSON form', () => {
        expect(
            problem(409, 'version-conflict', {
                extensions: { retryable: true },
            }).toJSON()['retryable'],
        ).toBe(true);
    });
});

describe('versionConflictCurrent', () => {
    it('reads the current version and state of a 409', () => {
        const error = problem(409, 'version-conflict', {
            extensions: { current: { version_number: 2, state: 'approved' } },
        });

        expect(versionConflictCurrent(error)).toEqual({
            versionNumber: 2,
            state: 'approved',
        });
    });

    it.each([
        ['missing', {}],
        ['not an object', { current: 'approved' }],
        ['null', { current: null }],
        ['unknown state', { current: { version_number: 2, state: 'weird' } }],
        [
            'text version',
            { current: { version_number: '2', state: 'approved' } },
        ],
        [
            'fractional version',
            { current: { version_number: 2.5, state: 'approved' } },
        ],
    ])('returns null when current is %s', (_label, extensions) => {
        expect(
            versionConflictCurrent(
                problem(409, 'version-conflict', { extensions }),
            ),
        ).toBeNull();
    });
});

describe('roundLockedRevision', () => {
    it('reads the revision of a locked round', () => {
        const error = problem(409, 'round-locked', {
            extensions: { revision: 2 },
        });

        expect(roundLockedRevision(error)).toBe(2);
    });

    it('is null without a revision and for other errors', () => {
        expect(roundLockedRevision(problem(409, 'round-locked'))).toBeNull();
        expect(
            roundLockedRevision(
                problem(409, 'version-conflict', {
                    extensions: { revision: 2 },
                }),
            ),
        ).toBeNull();
        expect(
            roundLockedRevision(
                problem(409, 'round-locked', { extensions: { revision: '2' } }),
            ),
        ).toBeNull();
        expect(roundLockedRevision(null)).toBeNull();
    });
});

describe('the other error classes', () => {
    it('names the endpoint and the reason of a shape error without any value', () => {
        const error = new ResponseShapeError({
            reason: 'shape',
            endpoint: 'api.me',
            status: 200,
            issues: [
                { path: 'id', code: 'invalid_type', message: 'Invalid input' },
            ],
        });

        expect(error.message).toContain('api.me');
        expect(error.message).toContain('id');
        expect(error.issues).toHaveLength(1);
        expect(error.status).toBe(200);
    });

    it('describes a shape error without issues by its reason', () => {
        const error = new ResponseShapeError({
            reason: 'malformed-json',
            endpoint: 'api.me',
            status: 200,
        });

        expect(error.message).toContain('malformed-json');
        expect(error.issues).toEqual([]);
    });

    it('carries the kind of a network error', () => {
        expect(new NetworkError('timeout', 'x').kind).toBe('timeout');
        expect(new NetworkError('timeout', 'x').message).toContain('timed out');
        expect(new NetworkError('network', 'x').message).toContain('network');
    });

    it('prefixes the field of a payload error', () => {
        const error = new PayloadBuildError('entries.0.rank', 'Too low');

        expect(error.field).toBe('entries.0.rank');
        expect(error.message).toBe('entries.0.rank: Too low');
        expect(new PayloadBuildError('', 'Bare').message).toBe('Bare');
    });
});
