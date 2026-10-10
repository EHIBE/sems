import { shallowRef } from 'vue';
import type { RealtimeOptions } from './config';
import { InvalidChannelError, RealtimeClosedError } from './errors';
import type {
    ConnectedEvent,
    ConnectionState,
    EchoClient,
    RealtimeChannel,
    RealtimeClient,
    SubscribeHandlers,
    Subscription,
    Unsubscribe,
} from './types';

interface Sink {
    message(event: string, data: unknown): void;
    subscribed(): void;
    error(error: unknown): void;
}

interface ChannelEntry {
    readonly channel: RealtimeChannel;
    readonly sinks: Set<Sink>;
    isSubscribed: boolean;
}

export function channelNameForUser(userId: number): string {
    return `user.${positiveId(userId, 'user')}`;
}

export function channelNameForJudge(assignmentId: number): string {
    return `judge.${positiveId(assignmentId, 'judge assignment')}`;
}

function positiveId(value: number, label: string): number {
    if (!Number.isInteger(value) || value < 1) {
        throw new InvalidChannelError(
            `The ${label} id must be a positive whole number.`,
        );
    }

    return value;
}

export function normaliseEventName(event: string): string {
    return event.startsWith('.') ? event.slice(1) : event;
}

export function buildEchoClient(
    client: RealtimeClient,
    options: Pick<RealtimeOptions, 'onError'>,
    onClosed: () => void = () => undefined,
): EchoClient {
    const state = shallowRef<ConnectionState>(client.connectionStatus());
    const entries = new Map<string, ChannelEntry>();
    const stateListeners = new Set<(state: ConnectionState) => void>();
    const connectedListeners = new Set<(event: ConnectedEvent) => void>();
    const reconnectListeners = new Set<() => void>();
    let hasConnected = state.value === 'connected';
    let closed = false;

    function assertOpen(): void {
        if (closed) {
            throw new RealtimeClosedError(
                'The realtime connection has been closed.',
            );
        }
    }

    function handleStateChange(next: ConnectionState): void {
        if (closed) {
            return;
        }

        const previous = state.value;
        state.value = next;

        for (const listener of stateListeners) {
            listener(next);
        }

        if (next !== 'connected' || previous === 'connected') {
            return;
        }

        const reconnect = hasConnected;
        hasConnected = true;

        for (const listener of connectedListeners) {
            listener({ reconnect });
        }

        if (reconnect) {
            for (const listener of reconnectListeners) {
                listener();
            }
        }
    }

    const stopWatching = client.onConnectionChange(handleStateChange);

    function open(name: string): ChannelEntry {
        const existing = entries.get(name);

        if (existing !== undefined) {
            return existing;
        }

        const channel = client.privateChannel(name);
        const created: ChannelEntry = {
            channel,
            sinks: new Set(),
            isSubscribed: false,
        };

        channel.listenToAll((event, data) => {
            for (const sink of created.sinks) {
                sink.message(event, data);
            }
        });
        channel.subscribed(() => {
            created.isSubscribed = true;

            for (const sink of created.sinks) {
                sink.subscribed();
            }
        });
        channel.error((error) => {
            for (const sink of created.sinks) {
                sink.error(error);
            }
        });
        entries.set(name, created);

        return created;
    }

    function release(name: string, sink: Sink): void {
        const entry = entries.get(name);

        if (entry === undefined) {
            return;
        }

        entry.sinks.delete(sink);

        if (entry.sinks.size > 0) {
            return;
        }

        entries.delete(name);

        if (!closed) {
            client.leave(name);
        }
    }

    function report<T>(handlers: SubscribeHandlers<T>, error: unknown): void {
        const sink = handlers.onError ?? options.onError;

        if (sink === undefined) {
            throw error;
        }

        sink(error);
    }

    function sinkFor<T>(handlers: SubscribeHandlers<T>): Sink {
        return {
            message(event, data) {
                try {
                    const payload = handlers.parse(data);
                    handlers.onMessage({
                        name: normaliseEventName(event),
                        payload,
                    });
                } catch (error) {
                    report(handlers, error);
                }
            },
            subscribed() {
                handlers.onSubscribed?.();
            },
            error(error) {
                report(handlers, error);
            },
        };
    }

    function subscribe<T>(
        name: string,
        handlers: SubscribeHandlers<T>,
    ): Subscription {
        assertOpen();

        const sink = sinkFor(handlers);
        const entry = open(name);
        entry.sinks.add(sink);

        if (entry.isSubscribed) {
            sink.subscribed();
        }

        let active = true;

        return {
            channel: name,
            unsubscribe() {
                if (!active) {
                    return;
                }

                active = false;
                release(name, sink);
            },
        };
    }

    function listen<T>(listeners: Set<T>, listener: T): Unsubscribe {
        listeners.add(listener);

        return () => {
            listeners.delete(listener);
        };
    }

    return {
        state,
        getState: () => state.value,
        isClosed: () => closed,
        socketId: () => client.socketId(),
        onStateChange: (callback) => listen(stateListeners, callback),
        onConnected: (callback) => listen(connectedListeners, callback),
        onReconnect: (callback) => listen(reconnectListeners, callback),
        subscribeUser: (userId, handlers) =>
            subscribe(channelNameForUser(userId), handlers),
        subscribeJudge: (assignmentId, handlers) =>
            subscribe(channelNameForJudge(assignmentId), handlers),
        disconnect() {
            if (closed) {
                return;
            }

            closed = true;
            stopWatching();
            entries.clear();
            client.leaveAllChannels();
            client.disconnect();
            state.value = 'disconnected';

            for (const listener of stateListeners) {
                listener('disconnected');
            }

            stateListeners.clear();
            connectedListeners.clear();
            reconnectListeners.clear();
            onClosed();
        },
    };
}
