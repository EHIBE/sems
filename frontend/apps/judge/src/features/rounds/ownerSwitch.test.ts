import { useToasts } from '@trackbase/ui';
import { afterEach, describe, expect, it } from 'vite-plus/test';
import { FakeBackend, PIN, problem } from '../../testing/backend';
import { boot, createWorld, settle } from '../../testing/world';
import { useSessionStore } from '../auth/useSessionStore';
import { useRoundsStore } from './useRoundsStore';

const FIRST_HANDLE = 'HYS-J03';
const OTHER_HANDLE = 'HYS-J09';

interface Held {
    release: (replacement?: Response) => void;
}

function start() {
    const backend = new FakeBackend();
    const world = createWorld(backend);
    const held: Held[] = [];
    let holding = 1;

    backend.hold = (_method, path) => {
        if (holding === 0 || path !== '/api/v1/judge/assignments') {
            return null;
        }

        holding -= 1;

        return new Promise<Response | null>((resolve) => {
            held.push({
                release: (replacement) => {
                    resolve(replacement ?? null);
                },
            });
        });
    };

    return { backend, world, held };
}

async function signInFirst(
    backend: FakeBackend,
    world: ReturnType<typeof createWorld>,
    held: Held[],
) {
    const booted = await boot(world);

    await settle();

    expect(held).toHaveLength(1);
    expect(backend.handle).toBe(FIRST_HANDLE);

    return {
        session: useSessionStore(booted.pinia),
        rounds: useRoundsStore(booted.pinia),
    };
}

type Session = ReturnType<typeof useSessionStore>;

const SWITCHES: readonly [
    string,
    (session: Session, backend: FakeBackend) => Promise<void>,
][] = [
    [
        'the judge signs out and another judge signs in',
        async (session, backend) => {
            await session.signOut();
            backend.handle = OTHER_HANDLE;
            await session.signIn(OTHER_HANDLE, PIN);
        },
    ],
    [
        'the judge signs out and signs in again',
        async (session) => {
            await session.signOut();
            await session.signIn(FIRST_HANDLE, PIN);
        },
    ],
    [
        'another judge signs in over the first',
        async (session, backend) => {
            backend.handle = OTHER_HANDLE;
            await session.signIn(OTHER_HANDLE, PIN);
        },
    ],
];

afterEach(() => {
    useToasts().clear();
});

describe('the rounds list when the judge changes while it loads', () => {
    it('applies a normal response', async () => {
        const { backend, world, held } = start();
        const { rounds } = await signInFirst(backend, world, held);

        expect(rounds.status).toBe('loading');

        held[0]?.release();
        await settle();

        expect(rounds.status).toBe('ready');
        expect(rounds.event?.name).toBe('Talent Show');
        expect(rounds.rounds.map((round) => round.id)).toEqual([7]);
    });

    it.each(SWITCHES)(
        'drops the late answer and keeps the new judge list when %s',
        async (_title, switchPerson) => {
            const { backend, world, held } = start();

            backend.assignmentId = 99;
            backend.eventName = 'Alpha show';

            const { session, rounds } = await signInFirst(backend, world, held);

            backend.assignmentId = 5;
            backend.eventName = 'Beta show';

            await switchPerson(session, backend);
            await settle();

            const connections = world.links.length;

            expect(held).toHaveLength(1);
            expect(rounds.status).toBe('ready');
            expect(rounds.event?.name).toBe('Beta show');
            expect(world.links.at(-1)?.assignmentId).toBe(5);

            held[0]?.release();
            await settle();

            expect(rounds.event?.name).toBe('Beta show');
            expect(rounds.status).toBe('ready');
            expect(world.links).toHaveLength(connections);
            expect(world.links.at(-1)?.assignmentId).toBe(5);
            expect(session.session?.assignmentId).toBe(5);
        },
    );

    it('does not announce a reopened round to the new judge because of a late answer', async () => {
        const { backend, world, held } = start();
        const { session, rounds } = await signInFirst(backend, world, held);

        backend.lockExternally(7);
        backend.eventName = 'Beta show';
        await session.signOut();
        backend.handle = OTHER_HANDLE;
        await session.signIn(OTHER_HANDLE, PIN);
        await settle();

        expect(rounds.rounds[0]?.locked).toBe(true);

        held[0]?.release();
        await settle();

        expect(rounds.event?.name).toBe('Beta show');
        expect(rounds.rounds[0]?.locked).toBe(true);
        expect(
            useToasts().toasts.value.map((toast) => toast.title),
        ).not.toContain('Round reopened');
    });

    it('does not show the failure of the first judge to the next one', async () => {
        const { backend, world, held } = start();
        const { session, rounds } = await signInFirst(backend, world, held);

        await session.signOut();
        backend.handle = OTHER_HANDLE;
        await session.signIn(OTHER_HANDLE, PIN);
        await settle();

        expect(rounds.status).toBe('ready');

        held[0]?.release(problem(500, 'server-error', 'Broken.'));
        await settle();

        expect(rounds.message).toBeNull();
        expect(rounds.status).toBe('ready');
    });

    it('does not turn the new judge list into an error when nothing had loaded yet', async () => {
        const { backend, world, held } = start();
        const { session, rounds } = await signInFirst(backend, world, held);

        await session.signOut();

        expect(rounds.status).toBe('idle');

        held[0]?.release(problem(500, 'server-error', 'Broken.'));
        await settle();

        expect(rounds.status).toBe('idle');
        expect(rounds.message).toBeNull();
    });
});
