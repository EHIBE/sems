import type { EchoOptions } from 'laravel-echo';
import Pusher from 'pusher-js';
import { authorizer } from './authorizer';
import type { TokenGetter } from './authorizer';
import { InvalidRealtimeConfigError } from './errors';

export type ReverbScheme = 'http' | 'https';

export interface ReverbEnvironment {
    readonly VITE_REVERB_APP_KEY?: string;
    readonly VITE_REVERB_HOST?: string;
    readonly VITE_REVERB_PORT?: string;
    readonly VITE_REVERB_SCHEME?: string;
}

export interface ReverbConnection {
    readonly key: string;
    readonly host: string;
    readonly port: number;
    readonly scheme: ReverbScheme;
}

export interface RealtimeOptions extends ReverbConnection {
    readonly authEndpoint: string;
    readonly getToken: TokenGetter;
    readonly onUnauthenticated?: () => void;
    readonly onError?: (error: unknown) => void;
    readonly fetcher?: typeof fetch;
    readonly authTimeoutMs?: number;
}

export type EchoConfig = EchoOptions<'reverb'>;

function parseScheme(value: string | undefined): ReverbScheme {
    if (value === undefined || value === '') {
        return 'https';
    }

    if (value === 'http' || value === 'https') {
        return value;
    }

    throw new InvalidRealtimeConfigError(
        'VITE_REVERB_SCHEME must be "http" or "https".',
    );
}

function parsePort(value: string | undefined): number {
    const port = Number(value);

    if (
        value === undefined ||
        !Number.isInteger(port) ||
        port < 1 ||
        port > 65535
    ) {
        throw new InvalidRealtimeConfigError(
            'VITE_REVERB_PORT must be a port number between 1 and 65535.',
        );
    }

    return port;
}

function requireText(value: string | undefined, name: string): string {
    if (value === undefined || value.trim() === '') {
        throw new InvalidRealtimeConfigError(`${name} is not set.`);
    }

    return value.trim();
}

export function readReverbEnvironment(
    environment: ReverbEnvironment,
): ReverbConnection {
    return {
        key: requireText(
            environment.VITE_REVERB_APP_KEY,
            'VITE_REVERB_APP_KEY',
        ),
        host: requireText(environment.VITE_REVERB_HOST, 'VITE_REVERB_HOST'),
        port: parsePort(environment.VITE_REVERB_PORT),
        scheme: parseScheme(environment.VITE_REVERB_SCHEME),
    };
}

export function createEchoConfig(options: RealtimeOptions): EchoConfig {
    return {
        broadcaster: 'reverb',
        Pusher,
        key: options.key,
        wsHost: options.host,
        wsPort: options.port,
        wssPort: options.port,
        forceTLS: options.scheme === 'https',
        enabledTransports: ['ws', 'wss'],
        disableStats: true,
        withoutInterceptors: true,
        channelAuthorization: {
            customHandler: authorizer(options.getToken, {
                endpoint: options.authEndpoint,
                fetcher: options.fetcher,
                timeoutMs: options.authTimeoutMs,
                onUnauthenticated: options.onUnauthenticated,
            }),
        },
    };
}
