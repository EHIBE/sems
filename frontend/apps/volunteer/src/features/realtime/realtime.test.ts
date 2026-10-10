import { disposeEcho } from '@trackbase/echo';
import { FakeRealtimeClient } from '@trackbase/echo/testing';
import {
    BROADCASTING_AUTH_PATH,
    createMemoryTokenProvider,
} from '@trackbase/api-client';
import { FakeScheduler, ManualClock } from '@trackbase/offline-queue/testing';
import { afterEach, describe, expect, it } from 'vite-plus/test';
import { isScheduleMessage, startStatusFeed, type FeedSignal } from './feed';
import { createLazyConnector } from './lazy';
import {
    createEchoConnector,
    linkStateOf,
    type RealtimeConnector,
    type RealtimeHandlers,
} from './link';

afterEach(() => {
    disposeEcho();
});

const ENVIRONMENT = {
    VITE_REVERB_APP_KEY: 'key',
    VITE_REVERB_HOST: 'uss.example',
    VITE_REVERB_PORT: '443',
    VITE_REVERB_SCHEME: 'https',
};

describe('the Echo connector', () => {
    function connect(
        client: FakeRealtimeClient,
        environment: Record<string, string | undefined> = ENVIRONMENT,
    ) {
        const log = {
            messages: [] as string[],
            reconnects: 0,
            states: [] as string[],
            unauthenticated: 0,
        };
        const connector = createEchoConnector({
            environment,
            authEndpoint: BROADCASTING_AUTH_PATH,
            tokens: createMemoryTokenProvider('tok'),
            onUnauthenticated: () => {
                log.unauthenticated += 1;
            },
            createClient: () => client,
        });
        const handlers: RealtimeHandlers = {
            onMessage: (payload) => {
                log.messages.push(payload.type);
            },
            onReconnect: () => {
                log.reconnects += 1;
            },
            onState: (state) => {
                log.states.push(state);
            },
        };

        return { log, link: connector(7, handlers) };
    }

    it('listens to the private user channel and passes messages on', () => {
        const client = new FakeRealtimeClient('connecting');
        const { log } = connect(client);

        client.channel('user.7').emit('.result.approved', {
            type: 'result.approved',
            summary: 'x',
        });

        expect(client.created).toEqual(['user.7']);
        expect(log.messages).toEqual(['result.approved']);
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

    it('ignores a message that is not an object', () => {
        const client = new FakeRealtimeClient('connected');
        const { log } = connect(client);

        client.channel('user.7').emit('.x', 'not an object');

        expect(log.messages).toEqual([]);
    });

    it('leaves the channel when stopped', () => {
        const client = new FakeRealtimeClient('connected');
        const { link } = connect(client);

        link.stop();

        expect(client.left).toContain('user.7');
        expect(client.disconnectCalls).toBe(1);
    });

    it('stays unavailable, without sockets, when Reverb is not configured', () => {
        const client = new FakeRealtimeClient();
        const { log, link } = connect(client, {});

        expect(log.states).toEqual(['unavailable']);
        expect(client.created).toEqual([]);

        link.stop();
    });

    it('maps the connection states', () => {
        expect(linkStateOf('connected')).toBe('connected');
        expect(linkStateOf('reconnecting')).toBe('connecting');
        expect(linkStateOf('failed')).toBe('disconnected');
    });
});

describe('the status feed (RT-04, polling fallback)', () => {
    function setup() {
        const scheduler = new FakeScheduler(new ManualClock());
        const signals: FeedSignal[] = [];
        const states: string[] = [];
        let handlers: RealtimeHandlers | null = null;
        let stopped = 0;
        const connector: RealtimeConnector = (_userId, given) => {
            handlers = given;

            return {
                stop: () => {
                    stopped += 1;
                },
            };
        };
        const feed = startStatusFeed({
            connector,
            scheduler,
            pollMs: 60_000,
            userId: 7,
            onSignal: (signal) => {
                signals.push(signal);
            },
            onState: (state) => {
                states.push(state);
            },
        });

        return {
            feed,
            scheduler,
            signals,
            states,
            stopped: () => stopped,
            emit: () => handlers,
        };
    }

    it('polls every minute while the socket is not connected', () => {
        const { scheduler, signals } = setup();

        scheduler.advance(60_000);
        scheduler.advance(60_000);

        expect(signals).toEqual(['poll', 'poll']);
    });

    it('stops polling while the socket is connected', () => {
        const { scheduler, signals, emit } = setup();

        emit()?.onState('connected');
        scheduler.advance(120_000);

        expect(signals).toEqual([]);

        emit()?.onState('disconnected');
        scheduler.advance(60_000);

        expect(signals).toEqual(['poll']);
    });

    it('turns messages and reconnects into refresh signals', () => {
        const { signals, emit } = setup();

        emit()?.onMessage({
            type: 'result.approved',
            edition: null,
            event: null,
            category: null,
            status: null,
            summary: null,
            url: null,
            occurred_at: null,
        });
        emit()?.onReconnect();

        expect(signals).toEqual(['message', 'reconnect']);
    });

    it('passes the link state on', () => {
        const { states, emit } = setup();

        emit()?.onState('connected');

        expect(states).toEqual(['connected']);
    });

    it('goes quiet when stopped', () => {
        const { feed, scheduler, signals, emit, stopped } = setup();

        feed.stop();
        emit()?.onReconnect();
        scheduler.advance(120_000);

        expect(signals).toEqual([]);
        expect(stopped()).toBe(1);
    });

    it('recognises schedule messages', () => {
        const base = {
            edition: null,
            event: null,
            category: null,
            status: null,
            summary: null,
            url: null,
            occurred_at: null,
        };

        expect(isScheduleMessage({ ...base, type: 'schedule.changed' })).toBe(
            true,
        );
        expect(isScheduleMessage({ ...base, type: 'result.approved' })).toBe(
            false,
        );
        expect(isScheduleMessage(null)).toBe(false);
    });
});

describe('the lazy connector (keeps the sockets out of the first load)', () => {
    const handlers: RealtimeHandlers = {
        onMessage: () => undefined,
        onReconnect: () => undefined,
        onState: () => undefined,
    };

    it('loads the real connector only when a link is started', async () => {
        let loads = 0;
        let started = 0;
        const connector = createLazyConnector(async () => {
            loads += 1;

            return () => {
                started += 1;

                return { stop: () => undefined };
            };
        });

        expect(loads).toBe(0);

        connector(7, handlers);
        await Promise.resolve();
        await Promise.resolve();

        expect([loads, started]).toEqual([1, 1]);
    });

    it('does not start a link that was stopped before it finished loading', async () => {
        let started = 0;
        const connector = createLazyConnector(async () => () => {
            started += 1;

            return { stop: () => undefined };
        });

        connector(7, handlers).stop();
        await Promise.resolve();
        await Promise.resolve();

        expect(started).toBe(0);
    });

    it('stops the real link when stopped later', async () => {
        let stops = 0;
        const connector = createLazyConnector(async () => () => ({
            stop: () => {
                stops += 1;
            },
        }));
        const link = connector(7, handlers);

        await Promise.resolve();
        await Promise.resolve();
        link.stop();

        expect(stops).toBe(1);
    });

    it('falls back to polling when the sockets cannot be loaded', async () => {
        const states: string[] = [];
        const connector = createLazyConnector(async () => {
            throw new Error('offline chunk');
        });

        connector(7, { ...handlers, onState: (state) => states.push(state) });
        await Promise.resolve();
        await Promise.resolve();

        expect(states).toEqual(['unavailable']);
    });
});
