import type { StorageWarning } from '@sems/offline-queue';
import {
    NetworkError,
    PayloadBuildError,
    ProblemError,
    RequestAbortedError,
    ResponseShapeError,
} from '@sems/api-client';
import { CacheMissError } from '@sems/offline-queue';
import { describe, expect, it } from 'vite-plus/test';
import { UnusableRoundError } from '../features/rounds/model';
import { buildBanners, type BannerInput } from './banners';
import { formatAge, formatBytes, formatDuration, plural } from './format';
import {
    describeFailure,
    firstFieldError,
    rateLimitedMessage,
    safeServerText,
} from './problems';

function problem(
    status: number,
    extras: Partial<ConstructorParameters<typeof ProblemError>[0]> = {},
): ProblemError {
    return new ProblemError({
        type: 'https://sems.example/problems/x',
        title: 'x',
        status,
        detail: 'server detail that must not be shown',
        endpoint: 'test',
        ...extras,
    });
}

describe('formatting', () => {
    it('writes plurals, sizes, durations and ages in plain words', () => {
        expect(plural(1, 'score', 'scores')).toBe('1 score');
        expect(plural(2, 'score', 'scores')).toBe('2 scores');
        expect(formatBytes(512)).toBe('512 B');
        expect(formatBytes(2048)).toBe('2 KB');
        expect(formatBytes(5 * 1024 * 1024)).toBe('5.0 MB');
        expect(formatDuration(900_000)).toBe('15 minutes');
        expect(formatDuration(90_000)).toBe('1 minute 30 seconds');
        expect(formatDuration(1000)).toBe('1 second');
        expect(formatDuration(3 * 3_600_000)).toBe('3 hours');
        expect(formatDuration(-5)).toBe('0 seconds');
        expect(formatAge(0, 30_000)).toBe('just now');
        expect(formatAge(0, 5 * 60_000)).toBe('5 minutes ago');
        expect(formatAge(0, 3 * 3_600_000)).toBe('3 hours ago');
        expect(formatAge(0, 72 * 3_600_000)).toBe('3 days ago');
    });
});

describe('failure messages', () => {
    it('are fixed words, never the server text', () => {
        const cases: Array<[unknown, string]> = [
            [problem(401), 'unauthenticated'],
            [problem(403), 'forbidden'],
            [problem(404), 'not-found'],
            [problem(409), 'round-locked'],
            [problem(422), 'validation'],
            [problem(429), 'rate-limited'],
            [problem(500), 'server'],
            [problem(418), 'unknown'],
            [new NetworkError('network', 'x'), 'offline'],
            [new NetworkError('timeout', 'x'), 'offline'],
            [new CacheMissError('x'), 'not-cached'],
            [new UnusableRoundError('x'), 'unusable'],
            [new RequestAbortedError('x'), 'aborted'],
            [
                new ResponseShapeError({
                    reason: 'shape',
                    endpoint: 'x',
                    status: 200,
                }),
                'shape',
            ],
            [new PayloadBuildError('f', 'm'), 'invalid-request'],
            [new Error('boom'), 'unknown'],
        ];

        for (const [error, kind] of cases) {
            const failure = describeFailure(error);

            expect(failure.kind).toBe(kind);
            expect(failure.message).not.toContain(
                'server detail that must not be shown',
            );
            expect(failure.message).not.toContain('boom');
        }
    });

    it('show the first field error of a validation problem, trimmed and capped', () => {
        const failure = describeFailure(
            problem(422, {
                errors: {
                    'scores.0.value': ['  The value must be from 0 to 10.  '],
                },
            }),
        );

        expect(failure.message).toBe('The value must be from 0 to 10.');
        expect(failure.fieldErrors).toEqual({
            'scores.0.value': ['  The value must be from 0 to 10.  '],
        });
        expect(firstFieldError({ a: [''], b: ['x'] })).toBe('x');
        expect(firstFieldError({})).toBeNull();
        expect(safeServerText('x'.repeat(500))).toHaveLength(300);
    });

    it('say how long to wait after a rate limit', () => {
        expect(
            describeFailure(problem(429, { retryAfterSeconds: 900 })).message,
        ).toBe('Too many attempts. Try again in 15 minutes.');
        expect(describeFailure(problem(429)).message).toBe(
            'Too many attempts. Wait a moment and try again.',
        );
        expect(rateLimitedMessage(30)).toBe(
            'Too many attempts. Try again in 30 seconds.',
        );
    });

    it('keep the work safe in the wording of a server fault', () => {
        expect(describeFailure(problem(503)).message).toContain(
            'safe on this device',
        );
    });
});

describe('banners', () => {
    const calm: BannerInput = {
        online: true,
        updateAvailable: false,
        sessionExpired: false,
        unsent: 0,
        needsFix: 0,
        failing: 0,
        warnings: [],
    };

    it('show nothing when all is well', () => {
        expect(buildBanners(calm)).toEqual([]);
        expect(buildBanners({ ...calm, maintenance: '' })).toEqual([]);
    });

    it('put the maintenance notice first while it is on (FR-JPG-006)', () => {
        const banners = buildBanners({
            ...calm,
            online: false,
            maintenance: 'Back at 5 pm',
        });

        expect(banners.map((banner) => banner.id)).toEqual([
            'maintenance',
            'offline',
        ]);
        expect(banners[0]?.message).toBe('Maintenance: Back at 5 pm');
    });

    it('tell a signed-out judge the scores are safe and offer to sign in', () => {
        const [banner] = buildBanners({
            ...calm,
            sessionExpired: true,
            unsent: 2,
        });

        expect(banner).toMatchObject({
            id: 'session',
            action: { type: 'sign-in', label: 'Sign in' },
        });
        expect(banner?.message).toContain('Your saved scores are safe');
        expect(
            buildBanners({ ...calm, sessionExpired: true, unsent: 2 }).some(
                (item) => item.id === 'outbox',
            ),
        ).toBe(false);
    });

    it('say when offline and when items wait or need a fix', () => {
        const banners = buildBanners({
            ...calm,
            online: false,
            unsent: 3,
            needsFix: 1,
        });

        expect(banners.map((banner) => banner.id)).toEqual([
            'offline',
            'needs-fix',
            'outbox',
        ]);
        expect(
            banners.find((banner) => banner.id === 'outbox')?.action,
        ).toBeNull();
    });

    it('leave waiting scores to the sync pill while online and sending works', () => {
        expect(
            buildBanners({ ...calm, unsent: 3 }).some(
                (banner) => banner.id === 'outbox',
            ),
        ).toBe(false);
    });

    it('explain waiting scores again once sending fails, with Send now', () => {
        const outbox = buildBanners({ ...calm, unsent: 3, failing: 1 }).find(
            (banner) => banner.id === 'outbox',
        );

        expect(outbox?.message).toBe(
            'Some scores were not sent yet. The app keeps trying.',
        );
        expect(outbox?.action).toEqual({ type: 'sync', label: 'Send now' });
    });

    it('warn about a large or stale queue and about a new version', () => {
        const warnings: StorageWarning[] = [
            {
                kind: 'queue-size',
                queuedBytes: 41 * 1024 * 1024,
                thresholdBytes: 40 * 1024 * 1024,
            },
            {
                kind: 'stale-queue',
                unsyncedForMs: 25 * 3_600_000,
                thresholdMs: 24 * 3_600_000,
            },
        ];
        const banners = buildBanners({
            ...calm,
            warnings,
            updateAvailable: true,
        });

        expect(banners.map((banner) => banner.id)).toEqual([
            'update',
            'storage-queue-size',
            'storage-stale-queue',
        ]);
        expect(banners[1]?.message).toContain('41.0 MB');
        expect(banners[2]?.message).toContain('25 hours');
    });
});
