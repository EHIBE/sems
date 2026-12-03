import {
    createMemoryTokenProvider,
    ProblemError,
    ResponseShapeError,
    type FetchLike,
} from '@sems/api-client';
import { describe, expect, it } from 'vite-plus/test';
import { bearerTokenOf, withUnauthorizedHook } from './authFetch';
import { createApiGateway } from './gateway';

function json(body: unknown, status = 200): Response {
    return new Response(JSON.stringify(body), {
        status,
        headers: { 'Content-Type': 'application/json' },
    });
}

interface Recorded {
    url: string;
    method: string | undefined;
    authorization: string | null;
}

function recorder(respond: () => Response): {
    fetch: FetchLike;
    calls: Recorded[];
} {
    const calls: Recorded[] = [];

    return {
        calls,
        fetch: async (input, init) => {
            calls.push({
                url: input,
                method: init.method,
                authorization: new Headers(init.headers).get('Authorization'),
            });

            return respond();
        },
    };
}

const eventBody = {
    id: 42,
    name: 'Basketball',
    category: 'Sports',
    rehearsal: true,
    sessions: [
        {
            id: 1,
            starts_at: '2026-12-14T10:00:00+08:00',
            ends_at: null,
            venue: 'Covered Area 1',
        },
    ],
    entries: [
        {
            id: 11,
            team_code: 'BC',
            team_name: 'Business College',
            squad_name: 'Red Lions',
            label: null,
        },
    ],
    points_table: [
        { rank: 1, points: 10 },
        { rank: 2, points: 7.5 },
    ],
    rounds: [
        { id: 8, name: 'Group stage', sequence: 1, kind: 'informational' },
    ],
    latest: [
        {
            round_id: null,
            version_number: 1,
            state: 'submitted',
            rejection_reason: null,
        },
    ],
};

describe('event and assignment reads (rehearsal flag and rounds)', () => {
    it('reads the event with its rounds and rehearsal flag', async () => {
        const { fetch, calls } = recorder(() => json(eventBody));
        const reads = createApiGateway({
            tokens: createMemoryTokenProvider('tok'),
            fetch,
        }).volunteer;
        const event = await reads.event(42);

        expect(calls[0]).toMatchObject({
            url: '/api/v1/volunteer/events/42',
            method: 'GET',
            authorization: 'Bearer tok',
        });
        expect(event.rehearsal).toBe(true);
        expect(event.whole_event).toBe(true);
        expect(event.rounds).toEqual([
            {
                id: 8,
                name: 'Group stage',
                sequence: 1,
                kind: 'informational',
                format: 'ranked',
                starts_at: null,
                ends_at: null,
                day: null,
                venue: null,
                is_deciding_match: false,
                sides: [],
            },
        ]);
        expect(event.sessions[0]?.starts_at).toBeInstanceOf(Date);
        expect(event.points_table[1]?.points).toBe(7.5);
    });

    it('refuses an event answer without the rehearsal flag instead of hiding the banner', async () => {
        const withoutFlag = Object.fromEntries(
            Object.entries(eventBody).filter(([key]) => key !== 'rehearsal'),
        );
        const { fetch } = recorder(() => json(withoutFlag));
        const reads = createApiGateway({
            tokens: createMemoryTokenProvider('tok'),
            fetch,
        }).volunteer;

        await expect(reads.event(42)).rejects.toBeInstanceOf(
            ResponseShapeError,
        );
    });

    it('reads assignments with the rehearsal flag and the bucket', async () => {
        const { fetch, calls } = recorder(() =>
            json({
                data: [
                    {
                        id: 42,
                        name: 'Basketball',
                        category: 'Sports',
                        is_primary: true,
                        next_starts_at: '2026-12-14T10:00:00+08:00',
                        venue: null,
                        locked: false,
                        rehearsal: true,
                    },
                ],
            }),
        );
        const reads = createApiGateway({
            tokens: createMemoryTokenProvider('tok'),
            fetch,
        }).volunteer;
        const list = await reads.assignments({ bucket: 'today' });

        expect(calls[0]?.url).toBe(
            '/api/v1/volunteer/assignments?bucket=today',
        );
        expect(list).toHaveLength(1);
        expect(list[0]?.rehearsal).toBe(true);
    });

    it('does not call the server without a token', async () => {
        const { fetch, calls } = recorder(() => json(eventBody));
        const reads = createApiGateway({
            tokens: createMemoryTokenProvider(),
            fetch,
        }).volunteer;

        await expect(reads.event(42)).rejects.toBeInstanceOf(ProblemError);
        expect(calls).toEqual([]);
    });
});

describe('the gateway', () => {
    it('serves the extended reads and the package calls from one object', async () => {
        const { fetch, calls } = recorder(() => json(eventBody));
        const gateway = createApiGateway({
            tokens: createMemoryTokenProvider('tok'),
            fetch,
        });

        expect((await gateway.volunteer.event(42)).rounds).toHaveLength(1);
        expect(typeof gateway.volunteer.submitResult).toBe('function');
        expect(typeof gateway.auth.loginVolunteer).toBe('function');
        expect(calls).toHaveLength(1);
    });
});

describe('the 401 hook', () => {
    it('reads the bearer token from the request headers', () => {
        expect(
            bearerTokenOf(new Headers({ Authorization: 'Bearer abc' })),
        ).toBe('abc');
        expect(bearerTokenOf({ Authorization: 'Bearer xyz' })).toBe('xyz');
        expect(bearerTokenOf(new Headers())).toBeNull();
        expect(bearerTokenOf(undefined)).toBeNull();
    });

    it('tells the app when a live token is refused', async () => {
        const tokens = createMemoryTokenProvider('live');
        let notified = 0;
        const hooked = withUnauthorizedHook(
            async () => json({}, 401),
            tokens,
            () => {
                notified += 1;
            },
        );

        await hooked('/api/v1/me', {
            headers: new Headers({ Authorization: 'Bearer live' }),
        });

        expect(notified).toBe(1);
    });

    it('ignores a refused sign-in (no token was sent)', async () => {
        const tokens = createMemoryTokenProvider('live');
        let notified = 0;
        const hooked = withUnauthorizedHook(
            async () => json({}, 401),
            tokens,
            () => {
                notified += 1;
            },
        );

        await hooked('/api/v1/auth/volunteer/login', {
            headers: new Headers(),
        });

        expect(notified).toBe(0);
    });

    it('ignores a late answer for a token that is no longer current', async () => {
        const tokens = createMemoryTokenProvider('new');
        let notified = 0;
        const hooked = withUnauthorizedHook(
            async () => json({}, 401),
            tokens,
            () => {
                notified += 1;
            },
        );

        await hooked('/api/v1/me', {
            headers: new Headers({ Authorization: 'Bearer old' }),
        });

        expect(notified).toBe(0);
    });

    it('leaves other statuses alone', async () => {
        let notified = 0;
        const hooked = withUnauthorizedHook(
            async () => json({}, 500),
            createMemoryTokenProvider('live'),
            () => {
                notified += 1;
            },
        );

        const response = await hooked('/x', {
            headers: new Headers({ Authorization: 'Bearer live' }),
        });

        expect(response.status).toBe(500);
        expect(notified).toBe(0);
    });
});
