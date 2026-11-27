import { isRateLimited, ProblemError } from '@sems/api-client';
import { describe, expect, it } from 'vite-plus/test';
import { ASSIGNMENT_ID, FakeBackend, HANDLE, PIN } from '../../testing/backend';
import { boot, createWorld, settle } from '../../testing/world';
import {
    describeLoginFailure,
    SIGN_IN_FAILED,
    SIGN_IN_INPUT_HINT,
    SIGN_IN_WINDOW_CLOSED,
} from './messages';
import { eventIdOfAbilities, isSessionExpired, SessionError } from './session';
import { useSessionStore } from './useSessionStore';
import type { StoredSession } from './vault';

function stored(overrides: Partial<StoredSession> = {}): StoredSession {
    return {
        owner: 'judge:42:hys-j03',
        handle: HANDLE,
        name: 'Judge Reyes',
        eventId: 42,
        assignmentId: ASSIGNMENT_ID,
        token: 'token-1',
        expiresAt: '2026-12-15T05:59:59+08:00',
        ...overrides,
    };
}

describe('the event of a judge token', () => {
    it('is read from the judge:event ability', () => {
        expect(eventIdOfAbilities(['judge:event:42'])).toBe(42);
        expect(eventIdOfAbilities(['volunteer', 'judge:event:7'])).toBe(7);
    });

    it('is missing when the ability is anything else', () => {
        expect(eventIdOfAbilities([])).toBeNull();
        expect(eventIdOfAbilities(['volunteer'])).toBeNull();
        expect(eventIdOfAbilities(['judge:event:abc'])).toBeNull();
        expect(eventIdOfAbilities(['judge:event:0'])).toBeNull();
        expect(eventIdOfAbilities(['judge:event:42:extra'])).toBeNull();
    });
});

describe('session expiry', () => {
    const now = Date.parse('2026-12-14T14:00:00+08:00');

    it('is expired without a token or after the expiry time', () => {
        expect(isSessionExpired(stored({ token: null }), now)).toBe(true);
        expect(
            isSessionExpired(
                stored({ expiresAt: '2026-12-14T13:00:00+08:00' }),
                now,
            ),
        ).toBe(true);
        expect(isSessionExpired(stored(), now)).toBe(false);
        expect(isSessionExpired(stored({ expiresAt: null }), now)).toBe(false);
    });
});

describe('signing in', () => {
    it('binds the session to the handle and the event, and keeps the token in memory and the owner store', async () => {
        const world = createWorld();
        const snapshot = await world.services.session.signIn(HANDLE, PIN);

        expect(snapshot.status).toBe('signed_in');
        expect(snapshot.session).toMatchObject({
            owner: 'judge:42:hys-j03',
            handle: HANDLE,
            name: 'Judge Reyes',
            eventId: 42,
            assignmentId: ASSIGNMENT_ID,
            expiresAt: '2026-12-15T05:59:59+08:00',
        });
        expect(world.tokens.get()).toBe(snapshot.session?.token);

        const vault = await world.cache.get(
            'meta',
            'judge:42:hys-j03',
            'session',
        );

        expect(vault?.value).toMatchObject({ owner: 'judge:42:hys-j03' });
    });

    it('sends the handle trimmed and the PIN as typed, and never keeps the PIN', async () => {
        const world = createWorld();

        await world.services.session.signIn('  hys-j03 ', PIN);

        const call = world.backend.callsTo('POST', /auth\/judge\/login$/)[0];

        expect(call?.body).toEqual({ handle: 'hys-j03', pin: PIN });

        const records = await world.cache.list('meta', 'judge:42:hys-j03');

        expect(JSON.stringify(records)).not.toContain(PIN);
    });

    it('keeps the assignment id of the login with the session', async () => {
        const backend = new FakeBackend();

        backend.assignmentId = 9;

        const world = createWorld(backend);
        const snapshot = await world.services.session.signIn(HANDLE, PIN);

        expect(snapshot.session?.assignmentId).toBe(9);

        world.tokens.clear();

        const restored = await world.services.session.restore();

        expect(restored.session?.assignmentId).toBe(9);
    });

    it('remembers a new assignment id when the server names another', async () => {
        const world = createWorld();
        const { session } = await world.services.session.signIn(HANDLE, PIN);

        expect(session).not.toBeNull();

        const same = await world.services.session.rememberAssignment(
            session ?? stored(),
            ASSIGNMENT_ID,
        );
        const changed = await world.services.session.rememberAssignment(
            session ?? stored(),
            11,
        );

        expect(same.assignmentId).toBe(ASSIGNMENT_ID);
        expect(changed.assignmentId).toBe(11);
        expect(
            (await world.services.session.restore()).session?.assignmentId,
        ).toBe(11);
    });

    it('never writes the session back once the token is gone', async () => {
        const world = createWorld();
        const { session } = await world.services.session.signIn(HANDLE, PIN);

        await world.services.session.signOut();

        const kept = await world.services.session.rememberAssignment(
            session ?? stored(),
            11,
        );

        expect(kept.assignmentId).toBe(ASSIGNMENT_ID);
        expect((await world.services.session.restore()).status).toBe(
            'signed_out',
        );
    });

    it('refuses a token that names no event', async () => {
        const world = createWorld();

        world.backend.leak = (_path, body) => ({
            ...body,
            abilities: ['volunteer'],
        });

        await expect(
            world.services.session.signIn(HANDLE, PIN),
        ).rejects.toBeInstanceOf(SessionError);
        expect(world.tokens.get()).toBeNull();
    });
});

describe('failed sign-ins', () => {
    it('say the same thing for a wrong PIN and for a handle that does not exist', async () => {
        const world = createWorld();
        const wrongPin = await world.services.session
            .signIn(HANDLE, '000000')
            .catch((error: unknown) => error);
        const unknown = await world.services.session
            .signIn('NOPE-J99', PIN)
            .catch((error: unknown) => error);

        expect(wrongPin).toBeInstanceOf(ProblemError);
        expect(unknown).toBeInstanceOf(ProblemError);
        expect(describeLoginFailure(wrongPin)).toBe(SIGN_IN_FAILED);
        expect(describeLoginFailure(unknown)).toBe(SIGN_IN_FAILED);
        expect(describeLoginFailure(wrongPin)).toBe(
            describeLoginFailure(unknown),
        );
        expect(SIGN_IN_FAILED).not.toMatch(
            /exist|unknown|handle does|no such/i,
        );
    });

    it('tell a judge with the right PIN that the sign-in window closed and keep any other 403 generic', () => {
        const closed = (detail: string): ProblemError =>
            new ProblemError({
                type: 'https://sems.example/problems/forbidden',
                title: 'Forbidden',
                status: 403,
                detail,
                endpoint: '/api/v1/auth/judge/login',
            });

        expect(describeLoginFailure(closed('sign-in-window-closed'))).toBe(
            SIGN_IN_WINDOW_CLOSED,
        );
        expect(describeLoginFailure(closed('Not allowed.'))).toBe(
            SIGN_IN_FAILED,
        );
    });

    it('lock out after five failures with the same answer for a real and an unknown handle', async () => {
        const world = createWorld();
        const real: unknown[] = [];
        const unknown: unknown[] = [];

        for (let attempt = 0; attempt < 5; attempt += 1) {
            real.push(
                await world.services.session
                    .signIn(HANDLE, '000000')
                    .catch((error: unknown) => error),
            );
            unknown.push(
                await world.services.session
                    .signIn('NOPE-J99', '000000')
                    .catch((error: unknown) => error),
            );
        }

        const lastReal = real.at(-1);
        const lastUnknown = unknown.at(-1);

        expect(isRateLimited(lastReal)).toBe(true);
        expect(isRateLimited(lastUnknown)).toBe(true);
        expect(describeLoginFailure(lastReal)).toBe(
            'Too many attempts. Try again in 15 minutes.',
        );
        expect(describeLoginFailure(lastReal)).toBe(
            describeLoginFailure(lastUnknown),
        );
        expect(
            lastReal instanceof ProblemError && lastReal.retryAfterSeconds,
        ).toBe(900);

        const correct = await world.services.session
            .signIn(HANDLE, PIN)
            .catch((error: unknown) => error);

        expect(isRateLimited(correct)).toBe(true);
    });

    it('asks for six digits before anything is sent', async () => {
        const world = createWorld();
        const failure = await world.services.session
            .signIn(HANDLE, '12345')
            .catch((error: unknown) => error);

        expect(describeLoginFailure(failure)).toBe(SIGN_IN_INPUT_HINT);
        expect(world.backend.requests).toHaveLength(0);
    });
});

describe('the sign-in store', () => {
    it('keeps the lock-out time and shows no error text that hints at the handle', async () => {
        const world = createWorld();
        const { pinia } = await boot(world, { signedIn: false });
        const session = useSessionStore(pinia);

        for (let attempt = 0; attempt < 5; attempt += 1) {
            expect(await session.signIn(HANDLE, '000000')).toBe(false);
        }

        expect(session.signInError).toBe(
            'Too many attempts. Try again in 15 minutes.',
        );
        expect(session.lockedUntil).toBe(world.clock.now() + 900_000);
        expect(session.status).toBe('signed_out');
    });

    it('goes to expired, not signed out, when the server ends the session', async () => {
        const world = createWorld();
        const { pinia } = await boot(world);
        const session = useSessionStore(pinia);

        expect(session.status).toBe('signed_in');

        await session.expire();

        expect(session.status).toBe('expired');
        expect(session.session?.token).toBeNull();
        expect(session.handle).toBe(HANDLE);
        expect(world.tokens.get()).toBeNull();
    });
});

describe('restoring a session', () => {
    it('signs a judge back in from the owner store while the token is valid', async () => {
        const world = createWorld();

        await world.services.session.signIn(HANDLE, PIN);
        world.tokens.clear();

        const restored = await world.services.session.restore();

        expect(restored.status).toBe('signed_in');
        expect(world.tokens.get()).toBe(restored.session?.token);
    });

    it('marks it expired, with the drafts left alone, once the token has run out', async () => {
        const world = createWorld();

        await world.services.session.signIn(HANDLE, PIN);
        world.clock.advance(24 * 60 * 60 * 1000);

        const restored = await world.services.session.restore();

        expect(restored.status).toBe('expired');
        expect(restored.session?.token).toBeNull();
        expect(restored.session?.owner).toBe('judge:42:hys-j03');
        expect(world.tokens.get()).toBeNull();
    });

    it('starts signed out when nothing is stored', async () => {
        const world = createWorld();

        expect((await world.services.session.restore()).status).toBe(
            'signed_out',
        );
    });
});

describe('signing out', () => {
    it('revokes the token, clears the memory and the stored session, and leaves the queue alone', async () => {
        const world = createWorld();
        const { pinia } = await boot(world);
        const session = useSessionStore(pinia);

        await world.cache.put(
            'results',
            'judge:42:hys-j03',
            'draft:7',
            { keep: true },
            1,
        );
        await session.signOut();
        await settle();

        expect(world.backend.callsTo('POST', /auth\/logout$/)).toHaveLength(1);
        expect(world.tokens.get()).toBeNull();
        expect((await world.services.session.restore()).status).toBe(
            'signed_out',
        );
        expect(
            await world.cache.get('results', 'judge:42:hys-j03', 'draft:7'),
        ).not.toBeNull();
    });

    it('still signs out on this device when the server cannot be reached', async () => {
        const world = createWorld();
        const { pinia } = await boot(world);
        const session = useSessionStore(pinia);

        world.setOnline(false);
        await session.signOut();

        expect(session.status).toBe('signed_out');
        expect(world.tokens.get()).toBeNull();
    });
});
