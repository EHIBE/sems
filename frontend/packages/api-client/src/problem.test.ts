import { describe, expect, it } from 'vite-plus/test';
import {
    localUnauthenticated,
    parseRetryAfter,
    problemFromResponse,
} from './problem';

const NOW = new Date('2026-12-14T06:00:00.000Z');

describe('parseRetryAfter', () => {
    it('reads delta seconds', () => {
        expect(parseRetryAfter('30', NOW)).toBe(30);
        expect(parseRetryAfter(' 0 ', NOW)).toBe(0);
    });

    it('reads an HTTP date relative to now', () => {
        expect(parseRetryAfter('Mon, 14 Dec 2026 06:01:30 GMT', NOW)).toBe(90);
    });

    it('never returns a negative wait', () => {
        expect(parseRetryAfter('Mon, 14 Dec 2026 05:00:00 GMT', NOW)).toBe(0);
    });

    it('caps the wait at one day', () => {
        expect(parseRetryAfter('999999999', NOW)).toBe(86_400);
        expect(parseRetryAfter('Wed, 14 Dec 2050 06:00:00 GMT', NOW)).toBe(
            86_400,
        );
    });

    it.each([[null], ['soon'], ['-5'], ['1.5'], ['']])(
        'returns null for %s',
        (value) => {
            expect(parseRetryAfter(value, NOW)).toBeNull();
        },
    );
});

describe('problemFromResponse', () => {
    it('keeps the members of a problem document and the extra ones', () => {
        const error = problemFromResponse({
            status: 409,
            endpoint: 'api.volunteer.results.update',
            body: {
                type: 'https://sems.example/problems/version-conflict',
                title: 'Version conflict',
                status: 409,
                detail: 'The result was already reviewed.',
                current: { version_number: 2, state: 'approved' },
            },
            retryAfterHeader: null,
            now: NOW,
        });

        expect(error.status).toBe(409);
        expect(error.slug).toBe('version-conflict');
        expect(error.detail).toBe('The result was already reviewed.');
        expect(error.extensions).toEqual({
            current: { version_number: 2, state: 'approved' },
        });
        expect(error.endpoint).toBe('api.volunteer.results.update');
    });

    it('trusts the HTTP status over the status in the body', () => {
        const error = problemFromResponse({
            status: 503,
            endpoint: 'x',
            body: {
                type: 'https://sems.example/problems/server-error',
                status: 200,
            },
            retryAfterHeader: '60',
            now: NOW,
        });

        expect(error.status).toBe(503);
        expect(error.retryAfterSeconds).toBe(60);
    });

    it('prefers the Retry-After header and falls back to the retry_after member', () => {
        const base = {
            status: 429,
            endpoint: 'x',
            now: NOW,
        };

        expect(
            problemFromResponse({
                ...base,
                body: { retry_after: 12 },
                retryAfterHeader: '30',
            }).retryAfterSeconds,
        ).toBe(30);
        expect(
            problemFromResponse({
                ...base,
                body: { retry_after: 12 },
                retryAfterHeader: null,
            }).retryAfterSeconds,
        ).toBe(12);
        expect(
            problemFromResponse({
                ...base,
                body: { retry_after: 'soon' },
                retryAfterHeader: null,
            }).retryAfterSeconds,
        ).toBeNull();
    });

    it('keeps the retryable flag of a conflict as a member', () => {
        const error = problemFromResponse({
            status: 409,
            endpoint: 'x',
            body: {
                type: 'https://sems.example/problems/version-conflict',
                detail: 'The same request is still being processed. Retry shortly.',
                retryable: true,
            },
            retryAfterHeader: null,
            now: NOW,
        });

        expect(error.retryable).toBe(true);
        expect(error.extensions).toEqual({ retryable: true });
    });

    it('keeps the field errors of a validation failure', () => {
        const error = problemFromResponse({
            status: 422,
            endpoint: 'x',
            body: {
                type: 'https://sems.example/problems/validation-failed',
                errors: {
                    reason: ['Too short.'],
                    photo: ['Required.', 'Bad.'],
                },
            },
            retryAfterHeader: null,
            now: NOW,
        });

        expect(error.errors).toEqual({
            reason: ['Too short.'],
            photo: ['Required.', 'Bad.'],
        });
    });

    it('drops malformed field errors instead of failing', () => {
        const error = problemFromResponse({
            status: 422,
            endpoint: 'x',
            body: { errors: { reason: 'Too short.' } },
            retryAfterHeader: null,
            now: NOW,
        });

        expect(error.errors).toEqual({});
        expect(error.status).toBe(422);
    });

    it.each([[undefined], [null], ['text'], [42], [[1, 2]]])(
        'builds a generic problem from a body that is %s',
        (body) => {
            const error = problemFromResponse({
                status: 502,
                endpoint: 'x',
                body,
                retryAfterHeader: null,
                now: NOW,
            });

            expect(error.type).toBe('about:blank');
            expect(error.slug).toBe('server-error');
            expect(error.status).toBe(502);
            expect(error.detail).toBe('');
            expect(error.title).toBe('Server error');
        },
    );

    it.each([
        [401, 'Unauthenticated'],
        [403, 'Forbidden'],
        [404, 'Not found'],
        [413, 'Payload too large'],
        [415, 'Unsupported media type'],
        [422, 'Validation failed'],
        [429, 'Too many requests'],
        [500, 'Server error'],
        [409, 'HTTP 409'],
    ])('titles a generic %i response as %s', (status, title) => {
        expect(
            problemFromResponse({
                status,
                endpoint: 'x',
                body: undefined,
                retryAfterHeader: null,
                now: NOW,
            }).title,
        ).toBe(title);
    });
});

describe('localUnauthenticated', () => {
    it('is a 401 problem for the endpoint', () => {
        const error = localUnauthenticated('api.me');

        expect(error.status).toBe(401);
        expect(error.slug).toBe('unauthenticated');
        expect(error.endpoint).toBe('api.me');
    });
});
