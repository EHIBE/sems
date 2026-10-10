import type { TokenProvider } from '@trackbase/api-client';
import {
    createEcho,
    disposeEcho,
    parseNotificationPayload,
    readReverbEnvironment,
    type ConnectionState,
    type CreateEchoOptions,
    type NotificationPayload,
    type ReverbEnvironment,
} from '@trackbase/echo';

export type LinkState =
    | 'connected'
    | 'connecting'
    | 'disconnected'
    | 'unavailable';

export interface RealtimeHandlers {
    onMessage(payload: NotificationPayload): void;
    onReconnect(): void;
    onState(state: LinkState): void;
}

export interface RealtimeLink {
    stop(): void;
}

export type RealtimeConnector = (
    userId: number,
    handlers: RealtimeHandlers,
) => RealtimeLink;

export interface ConnectorOptions {
    environment: ReverbEnvironment;
    authEndpoint: string;
    tokens: TokenProvider;
    onUnauthenticated: () => void;
    createClient?: CreateEchoOptions['createClient'];
}

const NO_LINK: RealtimeLink = {
    stop: () => undefined,
};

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
    return (userId, handlers) => {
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
            onError: () => undefined,
            createClient: options.createClient,
        });
        const stopState = echo.onStateChange((state) => {
            handlers.onState(linkStateOf(state));
        });
        const stopReconnect = echo.onReconnect(() => {
            handlers.onReconnect();
        });
        const subscription = echo.subscribeUser(userId, {
            parse: parseNotificationPayload,
            onMessage: (message) => {
                handlers.onMessage(message.payload);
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
