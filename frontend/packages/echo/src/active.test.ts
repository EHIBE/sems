import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { effectScope } from 'vue';
import {
    createEcho,
    disposeEcho,
    getEcho,
    hasEcho,
    onReconnect,
    subscribeJudge,
    subscribeUser,
} from './active';
import type { CreateEchoOptions } from './active';
import { RealtimeNotConfiguredError } from './errors';
import { acceptAnyPayload } from './payloads';
import { FakeRealtimeClient } from './testing';
import { useRealtime } from './use-realtime';

const BASE: Omit<CreateEchoOptions, 'createClient'> = {
    key: 'k',
    host: 'h.example',
    port: 443,
    scheme: 'https',
    authEndpoint: '/broadcasting/auth',
    getToken: () => 'token',
};

function install(client = new FakeRealtimeClient('connecting')) {
    const echo = createEcho({ ...BASE, createClient: () => client });

    return { client, echo };
}

afterEach(() => {
    disposeEcho();
});

describe('module-level realtime', () => {
    it('refuses to be used before createEcho', () => {
        expect(hasEcho()).toBe(false);
        expect(() => getEcho()).toThrow(RealtimeNotConfiguredError);
        expect(() =>
            subscribeUser(1, {
                parse: acceptAnyPayload,
                onMessage: () => undefined,
            }),
        ).toThrow(RealtimeNotConfiguredError);
        expect(() => onReconnect(() => undefined)).toThrow(
            RealtimeNotConfiguredError,
        );
    });

    it('hands the Echo config to the client factory', () => {
        let received: unknown = null;

        createEcho({
            ...BASE,
            createClient: (config) => {
                received = config;

                return new FakeRealtimeClient();
            },
        });

        expect(received).toMatchObject({
            broadcaster: 'reverb',
            key: 'k',
            wsHost: 'h.example',
        });
    });

    it('routes subscribeUser, subscribeJudge and onReconnect to the active client', () => {
        const { client } = install();
        const reconnects = vi.fn();

        subscribeUser(3, {
            parse: acceptAnyPayload,
            onMessage: () => undefined,
        });
        subscribeJudge(4, {
            parse: acceptAnyPayload,
            onMessage: () => undefined,
        });
        onReconnect(reconnects);
        client.setStatus('connected');
        client.setStatus('failed');
        client.setStatus('connected');

        expect(client.created).toEqual(['user.3', 'judge.4']);
        expect(reconnects).toHaveBeenCalledTimes(1);
        expect(hasEcho()).toBe(true);
    });

    it('closes the previous connection when a new one is created', () => {
        const first = install();
        const second = install();

        expect(first.client.disconnectCalls).toBe(1);
        expect(first.echo.isClosed()).toBe(true);
        expect(second.client.disconnectCalls).toBe(0);
        expect(getEcho()).toBe(second.echo);
    });

    it('forgets the connection when it is disconnected, for example on logout', () => {
        const { echo } = install();

        echo.disconnect();

        expect(hasEcho()).toBe(false);
    });

    it('does not forget a newer connection when an older one closes late', () => {
        const first = install();
        const second = install();

        first.echo.disconnect();

        expect(getEcho()).toBe(second.echo);
    });

    it('disposeEcho disconnects the active connection and is safe to repeat', () => {
        const { client } = install();

        disposeEcho();
        disposeEcho();

        expect(client.disconnectCalls).toBe(1);
        expect(hasEcho()).toBe(false);
    });
});

describe('useRealtime', () => {
    it('exposes the connection state reactively', () => {
        const { client, echo } = install();
        const realtime = useRealtime();

        expect(realtime.state).toBe(echo.state);
        expect(realtime.isConnected.value).toBe(false);

        client.setStatus('connected');

        expect(realtime.isConnected.value).toBe(true);
        expect(realtime.state.value).toBe('connected');
    });

    it('drops every subscription and listener when the component scope ends', () => {
        const { client } = install();
        const reconnects = vi.fn();
        const scope = effectScope();

        scope.run(() => {
            const realtime = useRealtime();
            realtime.subscribeUser(3, {
                parse: acceptAnyPayload,
                onMessage: () => undefined,
            });
            realtime.subscribeJudge(4, {
                parse: acceptAnyPayload,
                onMessage: () => undefined,
            });
            realtime.onReconnect(reconnects);
        });
        expect(client.left).toEqual([]);

        scope.stop();
        client.setStatus('connected');
        client.setStatus('failed');
        client.setStatus('connected');

        expect(client.left.sort()).toEqual(['judge.4', 'user.3']);
        expect(reconnects).not.toHaveBeenCalled();
    });

    it('keeps subscriptions of a scope-less caller until they unsubscribe', () => {
        const { client } = install();

        const subscription = useRealtime().subscribeUser(3, {
            parse: acceptAnyPayload,
            onMessage: () => undefined,
        });
        expect(client.left).toEqual([]);

        subscription.unsubscribe();

        expect(client.left).toEqual(['user.3']);
    });

    it('can be given an explicit client', () => {
        const { echo } = install();

        expect(useRealtime(echo).state).toBe(echo.state);
    });

    it('fails clearly when realtime was not set up', () => {
        expect(() => useRealtime()).toThrow(RealtimeNotConfiguredError);
    });
});
