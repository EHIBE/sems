import type {
    ConnectionState,
    RealtimeChannel,
    RealtimeClient,
    Unsubscribe,
} from '../types';

export class FakeChannel implements RealtimeChannel {
    readonly name: string;

    private readonly globals: ((event: string, data: unknown) => void)[] = [];
    private readonly subscribedCallbacks: (() => void)[] = [];
    private readonly errorCallbacks: ((error: unknown) => void)[] = [];

    constructor(name: string) {
        this.name = name;
    }

    listenToAll(callback: (event: string, data: unknown) => void): this {
        this.globals.push(callback);

        return this;
    }

    subscribed(callback: () => void): this {
        this.subscribedCallbacks.push(callback);

        return this;
    }

    error(callback: (error: unknown) => void): this {
        this.errorCallbacks.push(callback);

        return this;
    }

    emit(event: string, data: unknown): void {
        for (const callback of this.globals) {
            callback(event, data);
        }
    }

    succeed(): void {
        for (const callback of this.subscribedCallbacks) {
            callback();
        }
    }

    fail(error: unknown): void {
        for (const callback of this.errorCallbacks) {
            callback(error);
        }
    }

    listenerCount(): number {
        return this.globals.length;
    }
}

export class FakeRealtimeClient implements RealtimeClient {
    readonly channels = new Map<string, FakeChannel>();
    readonly created: string[] = [];
    readonly left: string[] = [];
    leaveAllCalls = 0;
    disconnectCalls = 0;
    status: ConnectionState;
    socket: string | undefined = 'socket-1';

    private readonly listeners = new Set<(state: ConnectionState) => void>();

    constructor(status: ConnectionState = 'connecting') {
        this.status = status;
    }

    privateChannel(name: string): FakeChannel {
        const existing = this.channels.get(name);

        if (existing !== undefined) {
            return existing;
        }

        const channel = new FakeChannel(name);
        this.channels.set(name, channel);
        this.created.push(name);

        return channel;
    }

    leave(name: string): void {
        this.left.push(name);
        this.channels.delete(name);
    }

    leaveAllChannels(): void {
        this.leaveAllCalls += 1;
        this.channels.clear();
    }

    connectionStatus(): ConnectionState {
        return this.status;
    }

    onConnectionChange(
        callback: (state: ConnectionState) => void,
    ): Unsubscribe {
        this.listeners.add(callback);

        return () => {
            this.listeners.delete(callback);
        };
    }

    socketId(): string | undefined {
        return this.socket;
    }

    disconnect(): void {
        this.disconnectCalls += 1;
    }

    setStatus(next: ConnectionState): void {
        this.status = next;

        for (const listener of this.listeners) {
            listener(next);
        }
    }

    listenerCount(): number {
        return this.listeners.size;
    }

    channel(name: string): FakeChannel {
        const channel = this.channels.get(name);

        if (channel === undefined) {
            throw new Error(`The channel ${name} is not open.`);
        }

        return channel;
    }
}
