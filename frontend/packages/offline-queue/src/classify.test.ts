import { describe, expect, it } from 'vite-plus/test';
import { classifyFailure } from './classify';

describe('classifyFailure (conflict matrix of docs/12)', () => {
    it('retries when there was no answer from the server', () => {
        expect(classifyFailure({ status: null })).toMatchObject({
            outcome: 'retry',
        });
    });

    it('pauses the queue on a 401', () => {
        expect(classifyFailure({ status: 401 })).toEqual({
            outcome: 'unauthenticated',
        });
    });

    it('retries server errors and maintenance', () => {
        for (const status of [500, 502, 503, 504]) {
            expect(classifyFailure({ status })).toMatchObject({
                outcome: 'retry',
            });
        }
    });

    it('retries rate limits and passes Retry-After on', () => {
        expect(
            classifyFailure({ status: 429, retryAfterSeconds: 45 }),
        ).toMatchObject({
            outcome: 'retry',
            retryAfterSeconds: 45,
        });
        expect(
            classifyFailure({ status: 503, retryAfterSeconds: null }),
        ).not.toHaveProperty('retryAfterSeconds');
        expect(classifyFailure({ status: 408 })).toMatchObject({
            outcome: 'retry',
        });
    });

    it('keeps the item for the volunteer to fix on 403, 404, 409, 413, 415 and 422', () => {
        for (const status of [400, 403, 404, 409, 413, 415, 422]) {
            expect(classifyFailure({ status })).toMatchObject({
                outcome: 'needs_fix',
            });
        }
    });

    it('uses the server detail, then the title, then a fallback as the reason', () => {
        expect(
            classifyFailure({
                status: 409,
                detail: 'Already submitted by Dan at 14:03',
                title: 'Conflict',
            }),
        ).toMatchObject({
            reason: 'Already submitted by Dan at 14:03',
        });
        expect(
            classifyFailure({
                status: 409,
                detail: '  ',
                title: 'Version conflict',
            }),
        ).toMatchObject({
            reason: 'Version conflict',
        });
        expect(classifyFailure({ status: 413 })).toMatchObject({
            reason: 'The photo is too large.',
        });
        expect(classifyFailure({ status: 418 })).toMatchObject({
            reason: 'The server rejected this item.',
        });
    });

    it('limits the length of a reason taken from the server', () => {
        const result = classifyFailure({
            status: 422,
            detail: 'x'.repeat(5000),
        });

        expect(result.outcome === 'needs_fix' ? result.reason.length : 0).toBe(
            300,
        );
    });

    it('keeps the structured details, such as the current server version, for the conflict screen', () => {
        const result = classifyFailure({
            status: 409,
            detail: 'conflict',
            details: { current: { version_number: 2, state: 'submitted' } },
        });

        expect(result).toEqual({
            outcome: 'needs_fix',
            reason: 'conflict',
            details: { current: { version_number: 2, state: 'submitted' } },
        });
    });
});
