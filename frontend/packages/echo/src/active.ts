import { buildEchoClient } from './client';
import { createEchoConfig } from './config';
import type { EchoConfig, RealtimeOptions } from './config';
import { createDefaultClient } from './default-client';
import { RealtimeNotConfiguredError } from './errors';
import type {
    EchoClient,
    RealtimeClient,
    SubscribeHandlers,
    Subscription,
    Unsubscribe,
} from './types';

export interface CreateEchoOptions extends RealtimeOptions {
    readonly createClient?: (config: EchoConfig) => RealtimeClient;
}

let active: EchoClient | null = null;

export function createEcho(options: CreateEchoOptions): EchoClient {
    disposeEcho();

    const create = options.createClient ?? createDefaultClient;
    const client = create(createEchoConfig(options));
    const created: EchoClient = buildEchoClient(client, options, () => {
        if (active === created) {
            active = null;
        }
    });

    active = created;

    return created;
}

export function getEcho(): EchoClient {
    if (active === null) {
        throw new RealtimeNotConfiguredError(
            'Call createEcho() after sign-in before using realtime.',
        );
    }

    return active;
}

export function hasEcho(): boolean {
    return active !== null;
}

export function disposeEcho(): void {
    active?.disconnect();
    active = null;
}

export function subscribeUser<T>(
    userId: number,
    handlers: SubscribeHandlers<T>,
): Subscription {
    return getEcho().subscribeUser(userId, handlers);
}

export function subscribeJudge<T>(
    assignmentId: number,
    handlers: SubscribeHandlers<T>,
): Subscription {
    return getEcho().subscribeJudge(assignmentId, handlers);
}

export function onReconnect(callback: () => void): Unsubscribe {
    return getEcho().onReconnect(callback);
}
