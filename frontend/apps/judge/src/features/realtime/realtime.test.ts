import { createMemoryTokenProvider } from '@trackbase/api-client';
import { disposeEcho } from '@trackbase/echo';
import { FakeRealtimeClient } from '@trackbase/echo/testing';
import { afterEach, describe, expect, it } from 'vite-plus/test';
import { settle } from '../../testing/world';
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
