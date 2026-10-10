import type { ConnectionStatus } from 'laravel-echo';
import type { ShallowRef } from 'vue';

export type ConnectionState = ConnectionStatus;

export type Unsubscribe = () => void;

export interface RealtimeMessage<T> {
    readonly name: string;
    readonly payload: T;
}

export interface SubscribeHandlers<T> {
    readonly parse: (payload: unknown) => T;
    readonly onMessage: (message: RealtimeMessage<T>) => void;
    readonly onSubscribed?: () => void;
    readonly onError?: (error: unknown) => void;
}

export interface Subscription {
    readonly channel: string;
    unsubscribe(): void;
}

export interface ConnectedEvent {
    readonly reconnect: boolean;
}

export interface RealtimeChannel {
    listenToAll(callback: (event: string, data: unknown) => void): unknown;
    subscribed(callback: () => void): unknown;
    error(callback: (error: unknown) => void): unknown;
}

export interface RealtimeClient {
    privateChannel(name: string): RealtimeChannel;
    leave(name: string): void;
    leaveAllChannels(): void;
    connectionStatus(): ConnectionState;
    onConnectionChange(callback: (state: ConnectionState) => void): Unsubscribe;
    socketId(): string | undefined;
    disconnect(): void;
}

export interface EchoClient {
    readonly state: Readonly<ShallowRef<ConnectionState>>;
    getState(): ConnectionState;
    isClosed(): boolean;
    socketId(): string | undefined;
    onStateChange(callback: (state: ConnectionState) => void): Unsubscribe;
    onConnected(callback: (event: ConnectedEvent) => void): Unsubscribe;
    onReconnect(callback: () => void): Unsubscribe;
    subscribeUser<T>(
        userId: number,
        handlers: SubscribeHandlers<T>,
    ): Subscription;
    subscribeJudge<T>(
        assignmentId: number,
        handlers: SubscribeHandlers<T>,
    ): Subscription;
    disconnect(): void;
}
