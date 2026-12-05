import {
    NetworkError,
    PayloadBuildError,
    ProblemError,
    ResponseShapeError,
} from '@sems/api-client';
import { CacheMissError } from '@sems/offline-queue';
import { describe, expect, it } from 'vite-plus/test';
import { buildBanners, type BannerInput } from './banners';
import {
    formatAge,
    formatBytes,
    formatDuration,
    formatPoints,
    formatSessionRange,
    ordinal,
    plural,
} from './format';
import { describeFailure, firstFieldError, safeServerText } from './problems';

function problem(
    status: number,
    extra: Partial<ConstructorParameters<typeof ProblemError>[0]> = {},
): ProblemError {
    return new ProblemError({
        type: 'https://sems.example/problems/x',
        title: 'x',
        status,
        detail: '',
        endpoint: 'test',
        ...extra,
    });
}

describe('describeFailure', () => {
    it.each([
        [problem(401), 'unauthenticated'],
        [problem(403), 'forbidden'],
        [problem(403, { detail: 'edit-window-closed' }), 'edit-window'],
        [
            problem(403, { detail: 'password-change-required' }),
            'password-change',
        ],
        [problem(404), 'not-found'],
        [problem(409, { detail: 'Already submitted.' }), 'conflict'],
        [problem(413), 'too-large'],
        [problem(415), 'unsupported'],
        [problem(422), 'validation'],
        [problem(429), 'rate-limited'],
        [problem(503), 'server'],
        [problem(418), 'unknown'],
        [new NetworkError('network', 'x'), 'offline'],
        [new NetworkError('timeout', 'x'), 'offline'],
        [
            new ResponseShapeError({
                reason: 'shape',
                endpoint: 'x',
                status: 200,
            }),
            'shape',
        ],
        [new PayloadBuildError('f', 'bad'), 'invalid-request'],
        [new CacheMissError('nothing'), 'not-cached'],
        [new Error('boom'), 'unknown'],
        ['text', 'unknown'],
    ])('classifies %#', (error, kind) => {
        expect(describeFailure(error).kind).toBe(kind);
    });

    it('never shows an internal error message', () => {
        expect(
            describeFailure(new Error('SQLSTATE[HY000] secret')).message,
        ).toBe('Something went wrong. Try again.');
    });

    it('carries the retry time of a rate limit', () => {
        const failure = describeFailure(
            problem(429, { retryAfterSeconds: 30 }),
        );

        expect(failure.retryAfterSeconds).toBe(30);
        expect(failure.message).toBe(
            'Too many attempts. Try again in 30 seconds.',
        );
    });

    it('uses the first validation message', () => {
        const failure = describeFailure(
            problem(422, { errors: { rank: ['Ranks have a gap.'] } }),
        );

        expect(failure.message).toBe('Ranks have a gap.');
        expect(failure.fieldErrors).toEqual({ rank: ['Ranks have a gap.'] });
    });

    it('trims long server text', () => {
        expect(safeServerText(`  ${'x'.repeat(400)}  `)).toHaveLength(300);
        expect(firstFieldError({ a: [' '], b: ['Second'] })).toBe('Second');
        expect(firstFieldError({})).toBeNull();
    });
});

describe('formatting', () => {
    it('formats sizes', () => {
        expect(formatBytes(512)).toBe('512 B');
        expect(formatBytes(2048)).toBe('2 KB');
        expect(formatBytes(1_572_864)).toBe('1.5 MB');
    });

    it('formats points and ordinals', () => {
        expect(formatPoints(10)).toBe('10');
        expect(formatPoints(6.5)).toBe('6.5');
        expect([1, 2, 3, 4, 11, 12, 13, 21, 22, 112].map(ordinal)).toEqual([
            '1st',
            '2nd',
            '3rd',
            '4th',
            '11th',
            '12th',
            '13th',
            '21st',
            '22nd',
            '112th',
        ]);
    });

    it('pluralises', () => {
        expect(plural(1, 'item', 'items')).toBe('1 item');
        expect(plural(0, 'item', 'items')).toBe('0 items');
    });

    it('formats durations', () => {
        expect(formatDuration(1000)).toBe('1 second');
        expect(formatDuration(30_000)).toBe('30 seconds');
        expect(formatDuration(90_000)).toBe('1 minute 30 seconds');
        expect(formatDuration(120_000)).toBe('2 minutes');
        expect(formatDuration(-5)).toBe('0 seconds');
    });

    it('formats ages', () => {
        const now = 10_000_000_000;

        expect(formatAge(now - 10_000, now)).toBe('just now');
        expect(formatAge(now - 5 * 60_000, now)).toBe('5 minutes ago');
        expect(formatAge(now - 3 * 3_600_000, now)).toBe('3 hours ago');
        expect(formatAge(now - 72 * 3_600_000, now)).toBe('3 days ago');
    });

    it('formats a session in Manila time', () => {
        expect(
            formatSessionRange(
                new Date('2026-12-14T10:00:00+08:00'),
                new Date('2026-12-14T12:00:00+08:00'),
            ),
        ).toBe('14 Dec 2026, 10:00 to 12:00');
        expect(formatSessionRange(null, null)).toBe('Time to be announced');
        expect(
            formatSessionRange(new Date('2026-12-14T10:00:00+08:00'), null),
        ).toBe('14 Dec 2026, 10:00');
    });
});

function banners(overrides: Partial<BannerInput> = {}): string[] {
    return buildBanners({
        online: true,
        updateAvailable: false,
        rehearsal: false,
        sessionExpired: false,
        unsent: 0,
        needsFix: 0,
        warnings: [],
        ...overrides,
    }).map((banner) => banner.id);
}

describe('buildBanners', () => {
    it('is quiet when all is well', () => {
        expect(banners()).toEqual([]);
        expect(banners({ maintenance: '' })).toEqual([]);
    });

    it('puts the maintenance notice first while it is on (FR-JPG-006)', () => {
        const [first] = buildBanners({
            maintenance: 'Back at 5 pm',
            online: false,
            updateAvailable: false,
            rehearsal: false,
            sessionExpired: false,
            unsent: 0,
            needsFix: 0,
            warnings: [],
        });

        expect(first).toEqual({
            id: 'maintenance',
            kind: null,
            tone: 'warning',
            message: 'Maintenance: Back at 5 pm',
            action: null,
        });
    });

    it('says when the device is offline', () => {
        expect(banners({ online: false })).toEqual(['offline']);
    });

    it('offers Sync now only when online', () => {
        const online = buildBanners({
            online: true,
            updateAvailable: false,
            rehearsal: false,
            sessionExpired: false,
            unsent: 2,
            needsFix: 0,
            warnings: [],
        });
        const offline = buildBanners({
            online: false,
            updateAvailable: false,
            rehearsal: false,
            sessionExpired: false,
            unsent: 2,
            needsFix: 0,
            warnings: [],
        });

        expect(online.find((banner) => banner.id === 'outbox')).toMatchObject({
            message: '2 items are waiting to be sent.',
            action: { type: 'sync' },
        });
        expect(
            offline.find((banner) => banner.id === 'outbox')?.action,
        ).toBeNull();
    });

    it('asks to sign in again and stops talking about syncing', () => {
        expect(banners({ sessionExpired: true, unsent: 3 })).toEqual([
            'session',
        ]);
    });

    it('announces an update, the rehearsal edition and items needing a fix', () => {
        expect(
            banners({ updateAvailable: true, rehearsal: true, needsFix: 1 }),
        ).toEqual(['update', 'needs-fix', 'rehearsal']);
    });

    it('warns about a large or old queue (FR-VOL-015)', () => {
        const result = buildBanners({
            online: true,
            updateAvailable: false,
            rehearsal: false,
            sessionExpired: false,
            unsent: 1,
            needsFix: 0,
            warnings: [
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
            ],
        });

        expect(result.map((banner) => banner.id)).toEqual([
            'storage-queue-size',
            'storage-stale-queue',
            'outbox',
        ]);
        expect(result[0]?.message).toContain('41.0 MB');
        expect(result[1]?.message).toContain('25 hours');
    });
});
