import {
    BROADCASTING_AUTH_PATH,
    type TokenProvider,
} from '@trackbase/api-client';
import { disposeEcho, type EchoConfig } from '@trackbase/echo';
import { FakeRealtimeClient } from '@trackbase/echo/testing';
import { useToasts } from '@trackbase/ui';
import type { Pinia } from 'pinia';
import { afterEach, describe, expect, it } from 'vite-plus/test';
import { ASSIGNMENT_ID, FakeBackend, HANDLE, PIN } from '../../testing/backend';
import { boot, createWorld, settle, type World } from '../../testing/world';
import { useSessionStore } from '../auth/useSessionStore';
import { useRoundsStore } from '../rounds/useRoundsStore';
import { useRoundStore } from '../rounds/useRoundStore';
import { createEchoConnector } from './link';

afterEach(() => {
    disposeEcho();
});

const ENVIRONMENT = {
    VITE_REVERB_APP_KEY: 'key',
    VITE_REVERB_HOST: 'uss.example',
    VITE_REVERB_PORT: '443',
    VITE_REVERB_SCHEME: 'https',
};

const POLL = 30_000;

async function lockEverything(world: World, pinia: Pinia): Promise<void> {
    const round = useRoundStore(pinia);

    await round.load(7);

    for (const entry of [31, 32, 33]) {
        for (const criterion of [1, 2, 3]) {
            round.setScore(entry, criterion, 8000);
        }
    }

    round.requestLock();
    await round.confirmLock();
    world.scheduler.advance(1000);
    await settle();
}

describe('the judge channel in the app', () => {
    it('subscribes to the assignment named by the login', async () => {
        const backend = new FakeBackend();

        backend.assignmentId = 9;

        const world = createWorld(backend);
        const { pinia } = await boot(world);

        expect(world.links).toHaveLength(1);
        expect(world.links[0]?.assignmentId).toBe(9);

        world.links[0]?.handlers.onState('connected');

        expect(useRoundsStore(pinia).link).toBe('connected');
    });

    it('follows the assignment id of the assignments when it changes, and remembers it', async () => {
        const world = createWorld();
        const { pinia } = await boot(world);

        expect(world.links.map((link) => link.assignmentId)).toEqual([
            ASSIGNMENT_ID,
        ]);

        world.backend.assignmentId = 11;
        world.scheduler.advance(POLL);
        await settle();

        expect(
            world.links.map((link) => [link.assignmentId, link.stopped]),
        ).toEqual([
            [ASSIGNMENT_ID, true],
            [11, false],
        ]);
        expect(useSessionStore(pinia).session?.assignmentId).toBe(11);
        expect(
            (await world.services.session.restore()).session?.assignmentId,
        ).toBe(11);
    });

    it('keeps one subscription while the assignment id stays the same', async () => {
        const world = createWorld();

        await boot(world);
        world.scheduler.advance(POLL);
        await settle();
        world.scheduler.advance(POLL);
        await settle();

        expect(world.links).toHaveLength(1);
        expect(world.links[0]?.stopped).toBe(false);
    });

    it('does not move on a copy of the assignments saved on the device', async () => {
        const world = createWorld();

        await boot(world);
        world.setOnline(false);
        world.backend.assignmentId = 11;
        world.scheduler.advance(POLL);
        await settle();

        expect(world.links).toHaveLength(1);
        expect(world.links[0]?.stopped).toBe(false);
    });

    it('catches up after a reconnect', async () => {
        const world = createWorld();
        const { pinia } = await boot(world);
        const rounds = useRoundsStore(pinia);

        world.backend.eventName = 'Talent Show Finals';
        world.links[0]?.handlers.onReconnect();
        await settle();

        expect(rounds.event?.name).toBe('Talent Show Finals');
    });

    it('closes the channel when the judge signs out', async () => {
        const world = createWorld();
        const { pinia } = await boot(world);

        await useSessionStore(pinia).signOut();

        expect(world.links[0]?.stopped).toBe(true);
    });

    it('stops listening when the session ends and listens again after signing in', async () => {
        const world = createWorld();
        const { pinia } = await boot(world);
        const session = useSessionStore(pinia);

        await session.expire();

        expect(world.links[0]?.stopped).toBe(true);

        await session.signIn(HANDLE, PIN);

        expect(world.links).toHaveLength(2);
        expect(world.links[1]?.assignmentId).toBe(ASSIGNMENT_ID);
        expect(world.links[1]?.stopped).toBe(false);
    });

    it('does not subscribe without a session', async () => {
        const world = createWorld();

        await boot(world, { signedIn: false });

        expect(world.links).toHaveLength(0);
    });

    it('refreshes the rounds when COA reopens a round', async () => {
        const world = createWorld();
        const { pinia } = await boot(world);
        const rounds = useRoundsStore(pinia);
        const round = useRoundStore(pinia);

        await lockEverything(world, pinia);
        await rounds.load();

        expect(rounds.rounds[0]?.locked).toBe(true);

        world.backend.unlock(7);
        world.links[0]?.handlers.onMessage();
        await settle();

        expect(rounds.rounds[0]?.locked).toBe(false);
        expect(round.revision).toBe(2);
        expect(round.editable).toBe(true);
    });
});

function urlOf(input: RequestInfo | URL): string {
    if (typeof input === 'string') {
        return input;
    }

    return input instanceof URL ? input.href : input.url;
}

interface Wired {
    client: FakeRealtimeClient;
    authorisations: Array<{ url: string; token: string | null }>;
    config: () => EchoConfig | null;
}

function wire(world: World): Wired {
    const client = new FakeRealtimeClient('connecting');
    const authorisations: Wired['authorisations'] = [];
    const tokens: TokenProvider = world.tokens;
    let created: EchoConfig | null = null;
    const fetcher: typeof fetch = (input, init) => {
        authorisations.push({
            url: urlOf(input),
            token: new Headers(init?.headers).get('Authorization'),
        });

        return Promise.resolve(
            new Response(JSON.stringify({ auth: 'key:signature' }), {
                status: 200,
            }),
        );
    };

    world.services.connector = createEchoConnector({
        environment: ENVIRONMENT,
        authEndpoint: BROADCASTING_AUTH_PATH,
        tokens,
        onUnauthenticated: () => {
            world.hooks.onUnauthorized();
        },
        fetcher,
        createClient: (config) => {
            created = config;

            return client;
        },
    });

    return { client, authorisations, config: () => created };
}

describe('live unlock notices through Echo', () => {
    it('opens the private channel of the assignment from the login', async () => {
        const world = createWorld();
        const { client } = wire(world);

        await boot(world);

        expect(client.created).toEqual([`judge.${ASSIGNMENT_ID}`]);
    });

    it('authorises the channel on the broadcasting path with the judge token', async () => {
        const world = createWorld();
        const { config, authorisations } = wire(world);

        await boot(world);

        const authorization = config()?.channelAuthorization;

        if (
            authorization === undefined ||
            !('customHandler' in authorization)
        ) {
            throw new Error('The connector has no custom authoriser.');
        }

        await new Promise<void>((resolve) => {
            authorization.customHandler(
                {
                    socketId: '1.2',
                    channelName: `private-judge.${ASSIGNMENT_ID}`,
                },
                () => {
                    resolve();
                },
            );
        });

        expect(BROADCASTING_AUTH_PATH).toBe('/broadcasting/auth');
        expect(authorisations).toEqual([
            {
                url: BROADCASTING_AUTH_PATH,
                token: `Bearer ${world.tokens.get()}`,
            },
        ]);
    });

    it('shows the connection and refreshes at once when COA unlocks the judge', async () => {
        const world = createWorld();
        const { client } = wire(world);
        const { pinia } = await boot(world);
        const rounds = useRoundsStore(pinia);
        const round = useRoundStore(pinia);

        await lockEverything(world, pinia);
        await rounds.load();

        expect(rounds.link).toBe('connecting');
        expect(rounds.rounds[0]?.locked).toBe(true);
        expect(round.phase).toBe('locked');

        client.setStatus('connected');

        expect(rounds.link).toBe('connected');

        world.backend.unlock(7);
        client.channel(`judge.${ASSIGNMENT_ID}`).emit('.judge.unlocked', {
            type: 'judge.unlocked',
        });
        await settle();

        expect(rounds.rounds[0]?.locked).toBe(false);
        expect(round.revision).toBe(2);
        expect(round.phase).toBe('open');
        expect(round.editable).toBe(true);
        expect(
            useToasts().toasts.value.some(
                (toast) =>
                    toast.title === 'Round reopened' &&
                    toast.description ===
                        'COA reopened Talent Show. You can edit your scores again.',
            ),
        ).toBe(true);
    });

    it('catches up after the socket drops and comes back', async () => {
        const world = createWorld();
        const { client } = wire(world);
        const { pinia } = await boot(world);
        const rounds = useRoundsStore(pinia);

        client.setStatus('connected');
        client.setStatus('disconnected');

        expect(rounds.link).toBe('disconnected');

        world.backend.eventName = 'Talent Show Finals';
        client.setStatus('connected');
        await settle();

        expect(rounds.link).toBe('connected');
        expect(rounds.event?.name).toBe('Talent Show Finals');
    });

    it('leaves the channel when the judge signs out', async () => {
        const world = createWorld();
        const { client } = wire(world);
        const { pinia } = await boot(world);

        await useSessionStore(pinia).signOut();

        expect(client.left).toEqual([`judge.${ASSIGNMENT_ID}`]);
        expect(client.disconnectCalls).toBe(1);
    });

    it('moves to the new assignment channel when the server names another', async () => {
        const world = createWorld();
        const { client } = wire(world);

        await boot(world);

        world.backend.assignmentId = 11;
        world.scheduler.advance(POLL);
        await settle();

        expect(client.created).toEqual([`judge.${ASSIGNMENT_ID}`, 'judge.11']);
        expect(client.left).toEqual([`judge.${ASSIGNMENT_ID}`]);
    });
});
