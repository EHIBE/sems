import type { TokenProvider } from '@trackbase/api-client';
import {
    acceptAnyPayload,
    createEcho,
    disposeEcho,
    readReverbEnvironment,
    type ConnectionState,
    type CreateEchoOptions,
    type ReverbEnvironment,
} from '@trackbase/echo';
import { NO_LINK, type LinkState, type RealtimeConnector } from './types';

export interface ConnectorOptions {
    environment: ReverbEnvironment;
    authEndpoint: string;
    tokens: TokenProvider;
    onUnauthenticated: () => void;
    fetcher?: typeof fetch;
    createClient?: CreateEchoOptions['createClient'];
}

export function linkStateOf(state: ConnectionState): LinkState {
    switch (state) {
        case 'connected':
            return 'connected';
        case 'connecting':
        case 'reconnecting':
            return 'connecting';
        case 'disconnected':
        case 'failed':
            return 'disconnected';
    }
}

export function createEchoConnector(
    options: ConnectorOptions,
): RealtimeConnector {
    return (assignmentId, handlers) => {
        let connection: ReturnType<typeof readReverbEnvironment>;

        try {
            connection = readReverbEnvironment(options.environment);
        } catch {
            handlers.onState('unavailable');

            return NO_LINK;
        }

        const echo = createEcho({
            ...connection,
            authEndpoint: options.authEndpoint,
            getToken: () => options.tokens.get(),
            onUnauthenticated: options.onUnauthenticated,
            fetcher: options.fetcher,
            onError: () => undefined,
            createClient: options.createClient,
        });
        const stopState = echo.onStateChange((state) => {
            handlers.onState(linkStateOf(state));
        });
        const stopReconnect = echo.onReconnect(() => {
            handlers.onReconnect();
        });
        const subscription = echo.subscribeJudge(assignmentId, {
            parse: acceptAnyPayload,
            onMessage: () => {
                handlers.onMessage();
            },
        });

        handlers.onState(linkStateOf(echo.getState()));

        return {
            stop() {
                subscription.unsubscribe();
                stopReconnect();
                stopState();
                disposeEcho();
            },
        };
    };
}
