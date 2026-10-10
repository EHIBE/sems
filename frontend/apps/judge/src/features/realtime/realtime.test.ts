import { createMemoryTokenProvider } from '@trackbase/api-client';
import { disposeEcho } from '@trackbase/echo';
import { FakeRealtimeClient } from '@trackbase/echo/testing';
import { useToasts } from '@trackbase/ui';
import { afterEach, describe, expect, it } from 'vite-plus/test';
import { FakeBackend } from '../../testing/backend';
import { boot, createWorld, settle } from '../../testing/world';
import { useSessionStore } from '../auth/useSessionStore';
import { useRoundsStore } from '../rounds/useRoundsStore';
import { useRoundStore } from '../rounds/useRoundStore';
import { createLazyConnector } from './lazy';
import { createEchoConnector, linkStateOf } from './link';
import type { RealtimeConnector, RealtimeHandlers } from './types';

afterEach(() => {
    disposeEcho();
});

const ENVIRONMENT = {
    VITE_REVERB_APP_KEY: 'key',
    VITE_REVERB_HOST: 'uss.example',
    VITE_REVERB_PORT: '443',
    VITE_REVERB_SCHEME: 'https',
};

function connect(
    client: FakeRealtimeClient,
    environment: Record<string, string | undefined> = ENVIRONMENT,
) {
    const log = {
        messages: 0,
        reconnects: 0,
        states: [] as string[],
        unauthenticated: 0,
    };
    const connector = createEchoConnector({
        environment,
        authEndpoint: '/broadcasting/auth',
        tokens: createMemoryTokenProvider('tok'),
        onUnauthenticated: () => {
            log.unauthenticated += 1;
        },
        createClient: () => client,
    });
    const handlers: RealtimeHandlers = {
        onMessage: () => {
            log.messages += 1;
        },
        onReconnect: () => {
            log.reconnects += 1;
        },
        onState: (state) => {
            log.states.push(state);
        },
    };

    return { log, link: connector(5, handlers) };
}

describe('the Echo connector for a judge', () => {
    it('listens to the private channel of the judge assignment and passes any message on', () => {
        const client = new FakeRealtimeClient('connecting');
        const { log } = connect(client);

        client
            .channel('judge.5')
            .emit('.round.unlocked', { anything: 'at all' });
        client.channel('judge.5').emit('.schedule.changed', 'text');

        expect(client.created).toEqual(['judge.5']);
        expect(log.messages).toBe(2);
        expect(log.states).toEqual(['connecting']);
    });

    it('reports state changes and reconnects', () => {
        const client = new FakeRealtimeClient('connecting');
        const { log } = connect(client);

        client.setStatus('connected');
        client.setStatus('disconnected');
        client.setStatus('connected');

        expect(log.states).toEqual([
            'connecting',
            'connected',
            'disconnected',
            'connected',
        ]);
        expect(log.reconnects).toBe(1);
    });

    it('leaves the channel when stopped', () => {
        const client = new FakeRealtimeClient('connected');
        const { link } = connect(client);

        link.stop();

        expect(client.left).toEqual(['judge.5']);
        expect(client.disconnectCalls).toBe(1);
    });

    it('says live updates are unavailable when Reverb is not configured', () => {
        const client = new FakeRealtimeClient('connected');
        const { log, link } = connect(client, {});

        expect(log.states).toEqual(['unavailable']);
        expect(client.created).toEqual([]);

        link.stop();
    });

    it('maps the Echo states to the four the app shows', () => {
        expect(linkStateOf('connected')).toBe('connected');
        expect(linkStateOf('connecting')).toBe('connecting');
        expect(linkStateOf('reconnecting')).toBe('connecting');
        expect(linkStateOf('disconnected')).toBe('disconnected');
        expect(linkStateOf('failed')).toBe('disconnected');
    });
});

describe('the lazy connector', () => {
    const handlers: RealtimeHandlers = {
        onMessage: () => undefined,
        onReconnect: () => undefined,
        onState: () => undefined,
    };

    it('connects once the code has loaded', async () => {
        const started: number[] = [];
        const connector: RealtimeConnector = (assignmentId) => {
            started.push(assignmentId);

            return { stop: () => undefined };
        };
        const lazy = createLazyConnector(() => Promise.resolve(connector));

        lazy(9, handlers);
        await settle();

        expect(started).toEqual([9]);
    });

    it('never connects when it was stopped before the code loaded, and stops the link after', async () => {
        const started: number[] = [];
        const stops: number[] = [];
        let release: (connector: RealtimeConnector) => void = () => undefined;
        const lazy = createLazyConnector(
            () =>
                new Promise<RealtimeConnector>((resolve) => {
                    release = resolve;
                }),
        );
        const early = lazy(1, handlers);

        early.stop();
        release((assignmentId) => {
            started.push(assignmentId);

            return { stop: () => stops.push(assignmentId) };
        });
        await settle();

        expect(started).toEqual([]);

        const late = createLazyConnector(() =>
            Promise.resolve<RealtimeConnector>((assignmentId) => {
                started.push(assignmentId);

                return { stop: () => stops.push(assignmentId) };
            }),
        )(2, handlers);

        await settle();
        late.stop();

        expect(started).toEqual([2]);
        expect(stops).toEqual([2]);
    });

    it('reports live updates as unavailable when the code cannot be loaded', async () => {
        const states: string[] = [];

        createLazyConnector(() => Promise.reject(new Error('chunk')))(1, {
            ...handlers,
            onState: (state) => states.push(state),
        });
        await settle();

        expect(states).toEqual(['unavailable']);
    });
});

describe('live unlock notices in the app', () => {
    function withAssignment(): FakeBackend {
        const backend = new FakeBackend();

        backend.loginExtras({ assignment_id: 5 });

        return backend;
    }

    it('subscribes to the judge channel when the server names the assignment', async () => {
        const world = createWorld(withAssignment());
        const { pinia } = await boot(world);

        expect(world.links).toHaveLength(1);
        expect(world.links[0]?.assignmentId).toBe(5);

        world.links[0]?.handlers.onState('connected');

        expect(useRoundsStore(pinia).link).toBe('connected');
    });

    it('polls instead when the server does not name it', async () => {
        const world = createWorld();
        const { pinia } = await boot(world);

        expect(world.links).toHaveLength(0);
        expect(useRoundsStore(pinia).link).toBe('unavailable');
    });

    it('refreshes the rounds and tells the judge when COA reopens a round', async () => {
        const world = createWorld(withAssignment());
        const { pinia } = await boot(world);
        const rounds = useRoundsStore(pinia);
        const round = useRoundStore(pinia);

        await round.load(7);
        round.setScore(31, 1, 8000);
        for (const entry of [31, 32, 33]) {
            for (const criterion of [1, 2, 3]) {
                round.setScore(entry, criterion, 8000);
            }
        }
        round.requestLock();
        await round.confirmLock();
        world.scheduler.advance(1000);
        await settle();
        await rounds.load();

        expect(rounds.rounds[0]?.locked).toBe(true);

        world.backend.unlock(7);
        world.links[0]?.handlers.onMessage();
        await settle();

        expect(rounds.rounds[0]?.locked).toBe(false);
        expect(round.revision).toBe(2);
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

    it('catches up after a reconnect', async () => {
        const world = createWorld(withAssignment());
        const { pinia } = await boot(world);
        const rounds = useRoundsStore(pinia);

        world.backend.eventName = 'Talent Show Finals';
        world.links[0]?.handlers.onReconnect();
        await settle();

        expect(rounds.event?.name).toBe('Talent Show Finals');
    });

    it('closes the channel when the judge signs out', async () => {
        const world = createWorld(withAssignment());
        const { pinia } = await boot(world);
        await useSessionStore(pinia).signOut();

        expect(world.links[0]?.stopped).toBe(true);
    });

    it('stops listening when the session ends', async () => {
        const world = createWorld(withAssignment());
        const { pinia } = await boot(world);
        await useSessionStore(pinia).expire();

        expect(world.links[0]?.stopped).toBe(true);
    });
});
