import {
    createMemoryTokenProvider,
    ProblemError,
    ResponseShapeError,
    type FetchLike,
} from '@trackbase/api-client';
import { describe, expect, it } from 'vite-plus/test';
import { ASSIGNMENT_ID, HANDLE, PIN } from '../testing/backend';
import { createWorld } from '../testing/world';
import { bearerTokenOf, withUnauthorizedHook } from './authFetch';
import { createApiGateway } from './gateway';

function json(body: unknown, status = 200): Response {
    return new Response(JSON.stringify(body), {
        status,
        headers: { 'Content-Type': 'application/json' },
    });
}

describe('the bearer token of a request', () => {
    it('is read from the Authorization header', () => {
        expect(bearerTokenOf({ Authorization: 'Bearer abc' })).toBe('abc');
        expect(
            bearerTokenOf(new Headers({ authorization: 'bearer xyz' })),
        ).toBe('xyz');
        expect(bearerTokenOf({ Authorization: 'Basic abc' })).toBeNull();
        expect(bearerTokenOf(undefined)).toBeNull();
        expect(bearerTokenOf({})).toBeNull();
    });
});

describe('the 401 hook', () => {
    function hooked(
        status: number,
        current: string | null,
        sent: string | null,
    ) {
        const tokens = createMemoryTokenProvider(current);
        let calls = 0;
        const inner: FetchLike = async () => new Response(null, { status });
        const fetch = withUnauthorizedHook(inner, tokens, () => {
            calls += 1;
        });

        return {
            run: () =>
                fetch(
                    '/x',
                    sent === null
                        ? {}
                        : { headers: { Authorization: `Bearer ${sent}` } },
                ),
            calls: () => calls,
        };
    }

    it('fires once for a 401 on the token that is in use', async () => {
        const probe = hooked(401, 'tok', 'tok');

        await probe.run();

        expect(probe.calls()).toBe(1);
    });

    it('stays quiet for other statuses, for an old token and for a login that has no token', async () => {
        for (const probe of [
            hooked(200, 'tok', 'tok'),
            hooked(401, 'new', 'old'),
            hooked(401, null, null),
            hooked(403, 'tok', 'tok'),
        ]) {
            await probe.run();

            expect(probe.calls()).toBe(0);
        }
    });
});

describe('the judge gateway', () => {
    async function signedIn() {
        const world = createWorld();

        await world.services.session.signIn(HANDLE, PIN);
        world.backend.requests.length = 0;

        return world;
    }

    it('calls the generated routes, with the token on every judge call and none on login', async () => {
        const world = createWorld();

        await world.services.session.signIn(HANDLE, PIN);
        await world.api.privacyNotice();
        await world.api.judge.assignments();
        await world.api.judge.round(7);
        await world.api.judge.myScores(7);
        await world.api.judge.saveScores(7, {
            revision: 1,
            scores: [{ event_entry_id: 31, criterion_id: 1, value: 9 }],
        });
        world.backend.fillAll(7, 8000);
        await world.api.judge.lockRound(7);
        await world.api.auth.logout();

        const calls = world.backend.requests.map((request) => [
            request.method,
            request.path,
            request.authorization === null ? 'none' : 'bearer',
        ]);

        expect(calls).toEqual([
            ['POST', '/api/v1/auth/judge/login', 'none'],
            ['GET', '/api/v1/privacy-notice', 'none'],
            ['GET', '/api/v1/judge/assignments', 'bearer'],
            ['GET', '/api/v1/judge/rounds/7', 'bearer'],
            ['GET', '/api/v1/judge/rounds/7/my-scores', 'bearer'],
            ['PUT', '/api/v1/judge/rounds/7/scores', 'bearer'],
            ['POST', '/api/v1/judge/rounds/7/lock', 'bearer'],
            ['POST', '/api/v1/auth/logout', 'bearer'],
        ]);
    });

    it('sends no cookies and no idempotency key on the judge calls', async () => {
        const world = await signedIn();

        await world.api.judge.saveScores(7, {
            revision: 1,
            scores: [{ event_entry_id: 31, criterion_id: 1, value: 9 }],
        });
        await world.api.judge.assignments();

        for (const request of world.backend.requests) {
            expect(request.credentials).toBe('omit');
            expect(request.idempotencyKey).toBeNull();
        }
    });

    it('does not call the server without a token', async () => {
        const world = createWorld();

        await expect(world.api.judge.assignments()).rejects.toMatchObject({
            status: 401,
        });
        expect(world.backend.requests).toHaveLength(0);
    });

    it('refuses to build a request from bad scores before sending anything', async () => {
        const world = await signedIn();

        await expect(
            world.api.judge.saveScores(7, {
                revision: 1,
                scores: [
                    { event_entry_id: 31, criterion_id: 1, value: 8.2851 },
                ],
            }),
        ).rejects.toThrow(/at most three decimal places/i);
        await expect(
            world.api.judge.saveScores(7, { revision: 0, scores: [] }),
        ).rejects.toThrow();
        expect(world.backend.requests).toHaveLength(0);
    });

    it('reads the handle, the name and the assignment id from the login', async () => {
        const world = createWorld();
        const login = await world.api.auth.loginJudge({
            handle: HANDLE,
            pin: PIN,
        });

        expect(login.judge).toEqual({
            handle: HANDLE,
            name: 'Judge Reyes',
            assignment_id: ASSIGNMENT_ID,
        });
        expect(login.abilities).toEqual(['judge:event:42']);
    });

    it('refuses a login without a usable assignment id', async () => {
        for (const judge of [
            { handle: HANDLE, name: 'Judge Reyes' },
            { handle: HANDLE, name: 'Judge Reyes', assignment_id: -1 },
            { handle: HANDLE, name: 'Judge Reyes', assignment_id: 'five' },
        ]) {
            const world = createWorld();

            world.backend.leak = (_path, body) => ({ ...body, judge });

            await expect(
                world.api.auth.loginJudge({ handle: HANDLE, pin: PIN }),
            ).rejects.toBeInstanceOf(ResponseShapeError);
        }
    });

    it('refuses a login that carries anything beyond the handle and the assignment id', async () => {
        const leaks: Array<
            (body: Record<string, unknown>) => Record<string, unknown>
        > = [
            (body) => ({ ...body, total: 86.5 }),
            (body) => ({ ...body, rank: 1 }),
            (body) => ({
                ...body,
                judge: {
                    handle: HANDLE,
                    name: 'Judge Reyes',
                    assignment_id: 5,
                    rank: 1,
                },
            }),
            (body) => ({
                ...body,
                judge: {
                    handle: HANDLE,
                    name: 'Judge Reyes',
                    assignment_id: 5,
                    other_judges: ['HYS-J04'],
                },
            }),
            (body) => ({
                ...body,
                judge: {
                    handle: HANDLE,
                    name: 'Judge Reyes',
                    assignment_id: 5,
                    judge_id: 9,
                },
            }),
        ];

        for (const leak of leaks) {
            const world = createWorld();

            world.backend.leak = (_path, body) => leak(body);

            await expect(
                world.api.auth.loginJudge({ handle: HANDLE, pin: PIN }),
            ).rejects.toBeInstanceOf(ResponseShapeError);
        }
    });

    it('reads the assignment id from the assignments too', async () => {
        const world = await signedIn();

        world.backend.assignmentId = 8;

        const assignments = await world.api.judge.assignments();

        expect(assignments.assignment_id).toBe(8);
        expect(assignments.event).toEqual({ id: 42, name: 'Talent Show' });
    });

    it('turns a lock-out into a rate-limit problem with the wait', async () => {
        const world = createWorld();

        for (let attempt = 0; attempt < 5; attempt += 1) {
            await world.api.auth
                .loginJudge({ handle: HANDLE, pin: '000000' })
                .catch(() => undefined);
        }

        const error = await world.api.auth
            .loginJudge({ handle: HANDLE, pin: PIN })
            .catch((failure: unknown) => failure);

        expect(error).toBeInstanceOf(ProblemError);
        expect(
            error instanceof ProblemError && [
                error.status,
                error.slug,
                error.retryAfterSeconds,
            ],
        ).toEqual([429, 'rate-limited', 900]);
    });

    it('carries the revision of a locked round on the 409', async () => {
        const world = await signedIn();

        world.backend.lockExternally(7);

        const error = await world.api.judge
            .saveScores(7, {
                revision: 1,
                scores: [{ event_entry_id: 31, criterion_id: 1, value: 9 }],
            })
            .catch((failure: unknown) => failure);

        expect(
            error instanceof ProblemError && [
                error.status,
                error.slug,
                error.extensions['revision'],
            ],
        ).toEqual([409, 'round-locked', 1]);
    });

    it('builds from a plain fetch too', async () => {
        const tokens = createMemoryTokenProvider('t');
        const gateway = createApiGateway({
            tokens,
            fetch: async () =>
                json({
                    assignment_id: 3,
                    event: { id: 1, name: 'E' },
                    rounds: [],
                }),
        });

        await expect(gateway.judge.assignments()).resolves.toEqual({
            assignment_id: 3,
            event: { id: 1, name: 'E' },
            rounds: [],
        });
    });
});
