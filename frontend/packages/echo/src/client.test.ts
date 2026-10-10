import { describe, expect, it, vi } from 'vite-plus/test';
import {
    buildEchoClient,
    channelNameForJudge,
    channelNameForUser,
    normaliseEventName,
} from './client';
import { InvalidChannelError, RealtimeClosedError } from './errors';
import { parseNotificationPayload, acceptAnyPayload } from './payloads';
import { FakeRealtimeClient } from './testing';
import type { EchoClient, SubscribeHandlers } from './types';

function setup(
    initial: 'connected' | 'connecting' = 'connecting',
    onError?: (error: unknown) => void,
) {
    const client = new FakeRealtimeClient(initial);
    const closed = vi.fn();
    const echo = buildEchoClient(client, { onError }, closed);

    return { client, echo, closed };
}

function collect<T>(parse: (payload: unknown) => T) {
    const messages: { name: string; payload: T }[] = [];
    const errors: unknown[] = [];
    const subscribed = vi.fn();
    const handlers: SubscribeHandlers<T> = {
        parse,
        onMessage: (message) => {
            messages.push({ name: message.name, payload: message.payload });
        },
        onSubscribed: subscribed,
        onError: (error) => {
            errors.push(error);
        },
    };

    return { handlers, messages, errors, subscribed };
}

function numberPayload(payload: unknown): number {
    if (typeof payload !== 'number') {
        throw new TypeError('not a number');
    }

    return payload;
}

describe('channel names', () => {
    it('uses the private channel names of docs/12', () => {
        expect(channelNameForUser(7)).toBe('user.7');
        expect(channelNameForJudge(9)).toBe('judge.9');
    });

    it('rejects ids that are not positive whole numbers', () => {
        for (const bad of [0, -1, 1.5, Number.NaN]) {
            expect(() => channelNameForUser(bad)).toThrow(InvalidChannelError);
            expect(() => channelNameForJudge(bad)).toThrow(InvalidChannelError);
        }
    });

    it('strips the leading dot of a custom event name', () => {
        expect(normaliseEventName('.result.approved')).toBe('result.approved');
        expect(normaliseEventName('ResultApproved')).toBe('ResultApproved');
    });
});

describe('subscriptions', () => {
    it('joins the private user channel and delivers parsed messages with a clean event name', () => {
        const { client, echo } = setup();
        const seen = collect(numberPayload);

        const subscription = echo.subscribeUser(7, seen.handlers);
        client.channel('user.7').emit('.result.approved', 5);
        client.channel('user.7').emit('ResultRejected', 6);

        expect(subscription.channel).toBe('user.7');
        expect(client.created).toEqual(['user.7']);
        expect(seen.messages).toEqual([
            { name: 'result.approved', payload: 5 },
            { name: 'ResultRejected', payload: 6 },
        ]);
    });

    it('joins the judge assignment channel', () => {
        const { client, echo } = setup();

        echo.subscribeJudge(12, collect(acceptAnyPayload).handlers);

        expect(client.created).toEqual(['judge.12']);
    });

    it('reports a payload that fails to parse and keeps listening', () => {
        const { client, echo } = setup();
        const seen = collect(numberPayload);
        echo.subscribeUser(7, seen.handlers);

        client.channel('user.7').emit('x', 'oops');
        client.channel('user.7').emit('x', 3);

        expect(seen.errors).toHaveLength(1);
        expect(seen.messages).toEqual([{ name: 'x', payload: 3 }]);
    });

    it('routes an exception thrown by the message handler to onError', () => {
        const { client, echo } = setup();
        const errors: unknown[] = [];
        echo.subscribeUser(7, {
            parse: acceptAnyPayload,
            onMessage: () => {
                throw new Error('handler broke');
            },
            onError: (error) => {
                errors.push(error);
            },
        });

        client.channel('user.7').emit('x', 1);

        expect(errors).toHaveLength(1);
    });

    it('falls back to the client-wide error handler and rethrows when there is none', () => {
        const global: unknown[] = [];
        const withGlobal = setup('connecting', (error) => {
            global.push(error);
        });
        withGlobal.echo.subscribeUser(7, {
            parse: numberPayload,
            onMessage: () => undefined,
        });
        withGlobal.client.channel('user.7').emit('x', 'bad');

        const without = setup();
        without.echo.subscribeUser(7, {
            parse: numberPayload,
            onMessage: () => undefined,
        });

        expect(global).toHaveLength(1);
        expect(() => {
            without.client.channel('user.7').emit('x', 'bad');
        }).toThrow('not a number');
    });

    it('reports a channel authorisation failure to the handler', () => {
        const { client, echo } = setup();
        const seen = collect(acceptAnyPayload);
        echo.subscribeUser(7, seen.handlers);

        client.channel('user.7').fail({ status: 403 });

        expect(seen.errors).toEqual([{ status: 403 }]);
    });

    it('tells the handler when the subscription succeeded, also for a late subscriber', () => {
        const { client, echo } = setup();
        const first = collect(acceptAnyPayload);
        const second = collect(acceptAnyPayload);
        echo.subscribeUser(7, first.handlers);

        client.channel('user.7').succeed();
        echo.subscribeUser(7, second.handlers);

        expect(first.subscribed).toHaveBeenCalledTimes(1);
        expect(second.subscribed).toHaveBeenCalledTimes(1);
    });

    it('shares one channel between subscribers and leaves it only after the last one unsubscribes', () => {
        const { client, echo } = setup();
        const first = collect(numberPayload);
        const second = collect(numberPayload);
        const a = echo.subscribeUser(7, first.handlers);
        const b = echo.subscribeUser(7, second.handlers);

        client.channel('user.7').emit('x', 1);
        a.unsubscribe();
        a.unsubscribe();
        client.channel('user.7').emit('x', 2);

        expect(client.created).toEqual(['user.7']);
        expect(client.channel('user.7').listenerCount()).toBe(1);
        expect(client.left).toEqual([]);
        expect(first.messages).toEqual([{ name: 'x', payload: 1 }]);
        expect(second.messages).toEqual([
            { name: 'x', payload: 1 },
            { name: 'x', payload: 2 },
        ]);

        b.unsubscribe();

        expect(client.left).toEqual(['user.7']);
    });

    it('opens a fresh channel when someone subscribes again after leaving', () => {
        const { client, echo } = setup();
        const first = echo.subscribeUser(7, collect(acceptAnyPayload).handlers);
        first.unsubscribe();

        echo.subscribeUser(7, collect(acceptAnyPayload).handlers);

        expect(client.created).toEqual(['user.7', 'user.7']);
    });

    it('keeps different channels apart', () => {
        const { client, echo } = setup();
        const user = collect(acceptAnyPayload);
        const judge = collect(acceptAnyPayload);
        echo.subscribeUser(7, user.handlers);
        echo.subscribeJudge(7, judge.handlers);

        client.channel('judge.7').emit('unlock', 1);

        expect(user.messages).toEqual([]);
        expect(judge.messages).toHaveLength(1);
    });

    it('does not accept an invalid id', () => {
        const { echo } = setup();

        expect(() =>
            echo.subscribeUser(0, collect(acceptAnyPayload).handlers),
        ).toThrow(InvalidChannelError);
    });
});

describe('connection state and reconnect (RT-04)', () => {
    it('starts from the client status and follows every change', () => {
        const { client, echo } = setup('connecting');
        const seen: string[] = [];
        echo.onStateChange((state) => {
            seen.push(state);
        });

        client.setStatus('connected');
        client.setStatus('disconnected');
        client.setStatus('connecting');

        expect(seen).toEqual(['connected', 'disconnected', 'connecting']);
        expect(echo.getState()).toBe('connecting');
        expect(echo.state.value).toBe('connecting');
    });

    it('does not call onReconnect for the first connection but does for each later one', () => {
        const { client, echo } = setup('connecting');
        const reconnects = vi.fn();
        const connected: boolean[] = [];
        echo.onReconnect(reconnects);
        echo.onConnected((event) => {
            connected.push(event.reconnect);
        });

        client.setStatus('connected');
        expect(reconnects).not.toHaveBeenCalled();

        client.setStatus('disconnected');
        client.setStatus('connecting');
        client.setStatus('connected');
        expect(reconnects).toHaveBeenCalledTimes(1);

        client.setStatus('failed');
        client.setStatus('connected');

        expect(reconnects).toHaveBeenCalledTimes(2);
        expect(connected).toEqual([false, true, true]);
    });

    it('treats a client that is already connected as having connected before', () => {
        const { client, echo } = setup('connected');
        const reconnects = vi.fn();
        echo.onReconnect(reconnects);

        client.setStatus('disconnected');
        client.setStatus('connected');

        expect(reconnects).toHaveBeenCalledTimes(1);
    });

    it('does not repeat the reconnect callback for a repeated connected status', () => {
        const { client, echo } = setup('connecting');
        const reconnects = vi.fn();
        echo.onReconnect(reconnects);
        client.setStatus('connected');
        client.setStatus('disconnected');
        client.setStatus('connected');

        client.setStatus('connected');

        expect(reconnects).toHaveBeenCalledTimes(1);
    });

    it('stops calling a listener after it unsubscribes', () => {
        const { client, echo } = setup('connecting');
        const reconnects = vi.fn();
        const stop = echo.onReconnect(reconnects);
        client.setStatus('connected');
        client.setStatus('disconnected');
        stop();

        client.setStatus('connected');

        expect(reconnects).not.toHaveBeenCalled();
    });

    it('exposes the socket id', () => {
        const { echo } = setup();

        expect(echo.socketId()).toBe('socket-1');
    });
});

describe('teardown on logout', () => {
    function opened(): {
        client: FakeRealtimeClient;
        echo: EchoClient;
        closed: ReturnType<typeof vi.fn>;
    } {
        const { client, echo, closed } = setup('connected');
        echo.subscribeUser(7, collect(acceptAnyPayload).handlers);

        return { client, echo, closed };
    }

    it('leaves every channel, stops watching the connection and disconnects', () => {
        const { client, echo, closed } = opened();

        echo.disconnect();

        expect(client.leaveAllCalls).toBe(1);
        expect(client.disconnectCalls).toBe(1);
        expect(client.listenerCount()).toBe(0);
        expect(echo.isClosed()).toBe(true);
        expect(echo.getState()).toBe('disconnected');
        expect(closed).toHaveBeenCalledTimes(1);
    });

    it('is safe to call twice', () => {
        const { client, echo, closed } = opened();

        echo.disconnect();
        echo.disconnect();

        expect(client.disconnectCalls).toBe(1);
        expect(closed).toHaveBeenCalledTimes(1);
    });

    it('refuses new subscriptions once closed', () => {
        const { echo } = opened();
        echo.disconnect();

        expect(() =>
            echo.subscribeUser(7, collect(acceptAnyPayload).handlers),
        ).toThrow(RealtimeClosedError);
        expect(() =>
            echo.subscribeJudge(7, collect(acceptAnyPayload).handlers),
        ).toThrow(RealtimeClosedError);
    });

    it('lets an old subscription handle unsubscribe without touching the closed connection', () => {
        const { client, echo } = setup('connected');
        const subscription = echo.subscribeUser(
            7,
            collect(acceptAnyPayload).handlers,
        );
        echo.disconnect();

        subscription.unsubscribe();

        expect(client.left).toEqual([]);
    });

    it('ignores connection changes after it was closed and drops its listeners', () => {
        const { client, echo } = setup('connected');
        const states: string[] = [];
        const reconnects = vi.fn();
        echo.onStateChange((state) => {
            states.push(state);
        });
        echo.onReconnect(reconnects);
        echo.disconnect();
        states.length = 0;

        client.setStatus('connected');

        expect(states).toEqual([]);
        expect(reconnects).not.toHaveBeenCalled();
        expect(echo.getState()).toBe('disconnected');
    });

    it('tells state listeners about the final disconnected state', () => {
        const { echo } = setup('connected');
        const states: string[] = [];
        echo.onStateChange((state) => {
            states.push(state);
        });

        echo.disconnect();

        expect(states).toEqual(['disconnected']);
    });
});

describe('notification payload', () => {
    it('reads the fields of docs/13 and nulls the missing ones', () => {
        expect(
            parseNotificationPayload({
                type: 'result.approved',
                event: 'Basketball',
                summary: 's',
                junk: 1,
            }),
        ).toEqual({
            type: 'result.approved',
            edition: null,
            event: 'Basketball',
            category: null,
            status: null,
            summary: 's',
            url: null,
            occurred_at: null,
        });
    });

    it('rejects a payload without a type or that is not an object', () => {
        expect(() => parseNotificationPayload({})).toThrow();
        expect(() => parseNotificationPayload({ type: 5 })).toThrow();
        expect(() => parseNotificationPayload(null)).toThrow();
        expect(() => parseNotificationPayload([])).toThrow();
        expect(() => parseNotificationPayload('result.approved')).toThrow();
    });
});
