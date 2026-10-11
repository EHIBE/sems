import type { Unsubscribe } from './types';

export interface OnlineSource {
    isOnline(): boolean;
    subscribe(listener: () => void): Unsubscribe;
}

export interface VisibilitySource {
    isVisible(): boolean;
    subscribe(listener: () => void): Unsubscribe;
}

export interface Scheduler {
    after(delayMs: number, task: () => void): Unsubscribe;
    every(intervalMs: number, task: () => void): Unsubscribe;
}

export type LockOutcome<T> =
    | { readonly acquired: true; readonly value: T }
    | { readonly acquired: false };

export interface LockProvider {
    runExclusive<T>(
        name: string,
        task: () => Promise<T>,
    ): Promise<LockOutcome<T>>;
}

export interface LockManagerLike {
    request<T>(
        name: string,
        options: { ifAvailable: true },
        callback: (lock: unknown) => Promise<T>,
    ): Promise<T>;
}

export interface EventSourceEnvironment {
    readonly target: EventTarget;
    readonly read: () => boolean;
}

function listen(
    target: EventTarget,
    types: readonly string[],
    listener: () => void,
): Unsubscribe {
    for (const type of types) {
        target.addEventListener(type, listener);
    }

    return () => {
        for (const type of types) {
            target.removeEventListener(type, listener);
        }
    };
}

export function createOnlineSource(
    environment: EventSourceEnvironment,
): OnlineSource {
    return {
        isOnline: () => environment.read(),
        subscribe: (listener) =>
            listen(environment.target, ['online', 'offline'], listener),
    };
}

export function createVisibilitySource(
    environment: EventSourceEnvironment,
): VisibilitySource {
    return {
        isVisible: () => environment.read(),
        subscribe: (listener) =>
            listen(environment.target, ['visibilitychange'], listener),
    };
}

export function browserOnlineSource(): OnlineSource {
    if (typeof window === 'undefined') {
        return { isOnline: () => true, subscribe: () => () => undefined };
    }

    return createOnlineSource({ target: window, read: () => navigator.onLine });
}

export function browserVisibilitySource(): VisibilitySource {
    if (typeof document === 'undefined') {
        return { isVisible: () => true, subscribe: () => () => undefined };
    }

    return createVisibilitySource({
        target: document,
        read: () => document.visibilityState === 'visible',
    });
}

export const systemScheduler: Scheduler = {
    after(delayMs, task) {
        const handle = setTimeout(task, delayMs);

        return () => {
            clearTimeout(handle);
        };
    },
    every(intervalMs, task) {
        const handle = setInterval(task, intervalMs);

        return () => {
            clearInterval(handle);
        };
    },
};

export function createInProcessLocks(): LockProvider {
    const held = new Set<string>();

    return {
        async runExclusive<T>(
            name: string,
            task: () => Promise<T>,
        ): Promise<LockOutcome<T>> {
            if (held.has(name)) {
                return { acquired: false };
            }

            held.add(name);

            try {
                return { acquired: true, value: await task() };
            } finally {
                held.delete(name);
            }
        },
    };
}

export function createWebLocks(manager: LockManagerLike): LockProvider {
    return {
        runExclusive<T>(
            name: string,
            task: () => Promise<T>,
        ): Promise<LockOutcome<T>> {
            return manager.request<LockOutcome<T>>(
                name,
                { ifAvailable: true },
                async (lock) => {
                    if (lock === null) {
                        return { acquired: false };
                    }

                    return { acquired: true, value: await task() };
                },
            );
        },
    };
}

export function browserLocks(): LockProvider {
    if (typeof navigator === 'undefined' || !('locks' in navigator)) {
        return createInProcessLocks();
    }

    return createWebLocks(navigator.locks);
}
