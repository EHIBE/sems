import Pusher from 'pusher-js';
import { describe, expect, it } from 'vite-plus/test';
import { createEchoConfig, readReverbEnvironment } from './config';
import type { EchoConfig, RealtimeOptions } from './config';
import { InvalidRealtimeConfigError } from './errors';
import { urlOf } from './testing/fetch';

const BASE: RealtimeOptions = {
    key: 'app-key',
    host: 'sems.example.edu',
    port: 443,
    scheme: 'https',
    authEndpoint: '/broadcasting/auth',
    getToken: () => 'token',
};

function handlerOf(config: EchoConfig) {
    const authorization = config.channelAuthorization;

    if (authorization === undefined || !('customHandler' in authorization)) {
        throw new Error(
            'The config has no custom channel authorisation handler.',
        );
    }

    return authorization.customHandler;
}

describe('createEchoConfig', () => {
    it('configures Reverb with the key, host, ports and the Pusher class', () => {
        const config = createEchoConfig(BASE);

        expect(config).toMatchObject({
            broadcaster: 'reverb',
            key: 'app-key',
            wsHost: 'sems.example.edu',
            wsPort: 443,
            wssPort: 443,
            enabledTransports: ['ws', 'wss'],
            disableStats: true,
            withoutInterceptors: true,
        });
        expect(config.Pusher).toBe(Pusher);
    });

    it('forces TLS for https and not for http', () => {
        expect(createEchoConfig(BASE).forceTLS).toBe(true);
        expect(
            createEchoConfig({ ...BASE, scheme: 'http', port: 8080 }),
        ).toMatchObject({
            forceTLS: false,
            wsPort: 8080,
            wssPort: 8080,
        });
    });

    it('authorises channels through a custom handler instead of cookies or a static header', () => {
        const config = createEchoConfig(BASE);

        expect(typeof handlerOf(config)).toBe('function');
        expect(config.bearerToken).toBeUndefined();
        expect(config.auth).toBeUndefined();
        expect(config.csrfToken).toBeUndefined();
    });

    it('posts channel authorisation to the configured endpoint with the current token', async () => {
        const calls: { url: string; auth: string | null }[] = [];
        let token = 'one';
        const fetcher: typeof fetch = (input, init) => {
            calls.push({
                url: urlOf(input),
                auth: new Headers(init?.headers).get('Authorization'),
            });

            return Promise.resolve(
                new Response(JSON.stringify({ auth: 'k:s' }), { status: 200 }),
            );
        };
        const config = createEchoConfig({
            ...BASE,
            authEndpoint: '/custom/auth',
            getToken: () => token,
            fetcher,
        });
        const handler = handlerOf(config);
        const run = () =>
            new Promise<void>((resolve) => {
                handler(
                    { socketId: '1.2', channelName: 'private-user.1' },
                    () => {
                        resolve();
                    },
                );
            });

        await run();
        token = 'two';
        await run();

        expect(calls).toEqual([
            { url: '/custom/auth', auth: 'Bearer one' },
            { url: '/custom/auth', auth: 'Bearer two' },
        ]);
    });
});

describe('readReverbEnvironment', () => {
    const ENV = {
        VITE_REVERB_APP_KEY: 'k',
        VITE_REVERB_HOST: 'host.example',
        VITE_REVERB_PORT: '8080',
        VITE_REVERB_SCHEME: 'http',
    };

    it('reads the four VITE_REVERB variables', () => {
        expect(readReverbEnvironment(ENV)).toEqual({
            key: 'k',
            host: 'host.example',
            port: 8080,
            scheme: 'http',
        });
    });

    it('defaults the scheme to https', () => {
        expect(
            readReverbEnvironment({ ...ENV, VITE_REVERB_SCHEME: undefined })
                .scheme,
        ).toBe('https');
        expect(
            readReverbEnvironment({ ...ENV, VITE_REVERB_SCHEME: '' }).scheme,
        ).toBe('https');
    });

    it('rejects a missing key or host, a bad port and an unknown scheme', () => {
        expect(() =>
            readReverbEnvironment({ ...ENV, VITE_REVERB_APP_KEY: undefined }),
        ).toThrow(InvalidRealtimeConfigError);
        expect(() =>
            readReverbEnvironment({ ...ENV, VITE_REVERB_HOST: '  ' }),
        ).toThrow(InvalidRealtimeConfigError);
        expect(() =>
            readReverbEnvironment({ ...ENV, VITE_REVERB_PORT: 'abc' }),
        ).toThrow(InvalidRealtimeConfigError);
        expect(() =>
            readReverbEnvironment({ ...ENV, VITE_REVERB_PORT: '70000' }),
        ).toThrow(InvalidRealtimeConfigError);
        expect(() =>
            readReverbEnvironment({ ...ENV, VITE_REVERB_PORT: undefined }),
        ).toThrow(InvalidRealtimeConfigError);
        expect(() =>
            readReverbEnvironment({ ...ENV, VITE_REVERB_SCHEME: 'ws' }),
        ).toThrow(InvalidRealtimeConfigError);
    });

    it('names the missing variable in the error', () => {
        expect(() => readReverbEnvironment({})).toThrow('VITE_REVERB_APP_KEY');
    });
});
