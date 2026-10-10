import Echo from 'laravel-echo';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { createEcho, disposeEcho } from './active';
import type { CreateEchoOptions } from './active';
import { adaptEcho } from './default-client';
import { acceptAnyPayload } from './payloads';
import { FakePusher } from './testing';
import type { EchoClient, RealtimeMessage } from './types';

const BASE: Omit<CreateEchoOptions, 'createClient'> = {
    key: 'k',
    host: 'h.example',
    port: 443,
    scheme: 'https',
    authEndpoint: '/broadcasting/auth',
    getToken: () => 'token',
};

function install(): { pusher: FakePusher; echo: EchoClient } {
    const pusher = new FakePusher();
    const echo = createEcho({
        ...BASE,
        createClient: (config) =>
            adaptEcho(new Echo({ ...config, client: pusher })),
    });

    return { pusher, echo };
}

afterEach(() => {
    disposeEcho();
});

describe('wrapper over the real laravel-echo with a fake Pusher', () => {
    it('subscribes to the private channel names Laravel authorises', () => {
        const { pusher, echo } = install();

        echo.subscribeUser(7, {
            parse: acceptAnyPayload,
            onMessage: () => undefined,
        });
        echo.subscribeJudge(9, {
            parse: acceptAnyPayload,
            onMessage: () => undefined,
        });

        expect(pusher.subscribeCalls).toEqual([
            'private-user.7',
            'private-judge.9',
        ]);
    });

    it('delivers events with the namespace removed and custom names kept', () => {
        const { pusher, echo } = install();
        const messages: RealtimeMessage<unknown>[] = [];
        echo.subscribeUser(7, {
            parse: acceptAnyPayload,
            onMessage: (message) => {
                messages.push(message);
            },
        });

        pusher.emit('private-user.7', 'App\\Events\\ResultApproved', { id: 1 });
        pusher.emit('private-user.7', 'result.rejected', { id: 2 });
        pusher.emit('private-user.7', 'pusher:internal', {});

        expect(messages).toEqual([
            { name: 'ResultApproved', payload: { id: 1 } },
            { name: 'result.rejected', payload: { id: 2 } },
        ]);
    });

    it('tells the handler about a successful subscription and about a refused one', () => {
        const { pusher, echo } = install();
        const onSubscribed = vi.fn();
        const errors: unknown[] = [];
        echo.subscribeUser(7, {
            parse: acceptAnyPayload,
            onMessage: () => undefined,
            onSubscribed,
            onError: (error) => {
                errors.push(error);
            },
        });

        pusher.succeed('private-user.7');
        pusher.reject('private-user.7', { status: 403 });

        expect(onSubscribed).toHaveBeenCalledTimes(1);
        expect(errors).toEqual([{ status: 403 }]);
    });

    it('unsubscribes from the Pusher channel when the last listener leaves', () => {
        const { pusher, echo } = install();
        const first = echo.subscribeUser(7, {
            parse: acceptAnyPayload,
            onMessage: () => undefined,
        });
        const second = echo.subscribeUser(7, {
            parse: acceptAnyPayload,
            onMessage: () => undefined,
        });

        first.unsubscribe();
        expect(pusher.unsubscribeCalls).toEqual([]);

        second.unsubscribe();

        expect(pusher.unsubscribeCalls).toContain('private-user.7');
    });

    it('follows the Pusher connection state and reports a reconnect', () => {
        const { pusher, echo } = install();
        const states: string[] = [];
        const reconnects = vi.fn();
        echo.onStateChange((state) => {
            states.push(state);
        });
        echo.onReconnect(reconnects);

        pusher.connection.transitionTo('connecting');
        pusher.connection.transitionTo('connected');
        pusher.connection.transitionTo('unavailable');
        pusher.connection.transitionTo('connecting');
        pusher.connection.transitionTo('connected');

        expect(states).toEqual([
            'connecting',
            'connected',
            'failed',
            'connecting',
            'connected',
        ]);
        expect(reconnects).toHaveBeenCalledTimes(1);
        expect(echo.socketId()).toBe('fake-socket');
    });

    it('tears everything down on logout', () => {
        const { pusher, echo } = install();
        echo.subscribeUser(7, {
            parse: acceptAnyPayload,
            onMessage: () => undefined,
        });
        pusher.connection.transitionTo('connected');

        echo.disconnect();

        expect(pusher.unsubscribeCalls).toContain('private-user.7');
        expect(pusher.disconnectCalls).toBe(1);
        expect(pusher.connection.boundCount()).toBe(0);
        expect(echo.getState()).toBe('disconnected');
    });
});
