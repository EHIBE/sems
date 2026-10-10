import { computed, getCurrentScope, onScopeDispose } from 'vue';
import type { ComputedRef, ShallowRef } from 'vue';
import { getEcho } from './active';
import type {
    ConnectionState,
    EchoClient,
    SubscribeHandlers,
    Subscription,
    Unsubscribe,
} from './types';

export interface Realtime {
    readonly state: Readonly<ShallowRef<ConnectionState>>;
    readonly isConnected: ComputedRef<boolean>;
    subscribeUser<T>(
        userId: number,
        handlers: SubscribeHandlers<T>,
    ): Subscription;
    subscribeJudge<T>(
        assignmentId: number,
        handlers: SubscribeHandlers<T>,
    ): Subscription;
    onReconnect(callback: () => void): Unsubscribe;
}

export function useRealtime(client: EchoClient = getEcho()): Realtime {
    const cleanups: Unsubscribe[] = [];

    if (getCurrentScope() !== undefined) {
        onScopeDispose(() => {
            for (const cleanup of cleanups.splice(0)) {
                cleanup();
            }
        });
    }

    function track(subscription: Subscription): Subscription {
        cleanups.push(() => {
            subscription.unsubscribe();
        });

        return subscription;
    }

    return {
        state: client.state,
        isConnected: computed(() => client.state.value === 'connected'),
        subscribeUser: (userId, handlers) =>
            track(client.subscribeUser(userId, handlers)),
        subscribeJudge: (assignmentId, handlers) =>
            track(client.subscribeJudge(assignmentId, handlers)),
        onReconnect(callback) {
            const stop = client.onReconnect(callback);
            cleanups.push(stop);

            return stop;
        },
    };
}
