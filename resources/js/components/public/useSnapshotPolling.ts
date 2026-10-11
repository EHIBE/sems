import { ref, shallowRef, type Ref, type ShallowRef } from 'vue';
import { isNewer, parseSnapshot } from './snapshot';
import type { Snapshot } from './types';

export type PollStatus = 'idle' | 'live' | 'offline' | 'error';

export type Fetcher = (input: string, init: RequestInit) => Promise<Response>;

export interface Signal {
    current(): boolean;
    subscribe(listener: () => void): () => void;
}

export interface PollingOptions {
    endpoint: string;
    initial: Snapshot | null;
    fetcher?: Fetcher;
    visibility?: Signal;
    connectivity?: Signal;
    intervalMs?: number;
    maxBackoffMs?: number;
    requestTimeoutMs?: number;
    jitter?: () => number;
    now?: () => number;
    immediate?: boolean;
}

export interface SnapshotPolling {
    snapshot: ShallowRef<Snapshot | null>;
    status: Ref<PollStatus>;
    online: Ref<boolean>;
    failures: Ref<number>;
    lastCheckedAt: Ref<number | null>;
    start(): void;
    stop(): void;
    refresh(): Promise<void>;
}

export const DEFAULT_INTERVAL_MS = 30_000;
export const DEFAULT_MAX_BACKOFF_MS = 300_000;
export const DEFAULT_REQUEST_TIMEOUT_MS = 10_000;

export function documentVisibility(
    doc: Pick<
        Document,
        'visibilityState' | 'addEventListener' | 'removeEventListener'
    > = document,
): Signal {
    return {
        current: () => doc.visibilityState !== 'hidden',
        subscribe: (listener) => {
            doc.addEventListener('visibilitychange', listener);

            return () => doc.removeEventListener('visibilitychange', listener);
        },
    };
}

export function browserConnectivity(
    win: Pick<Window, 'addEventListener' | 'removeEventListener'> & {
        navigator: Pick<Navigator, 'onLine'>;
    } = window,
): Signal {
    return {
        current: () => win.navigator.onLine,
        subscribe: (listener) => {
            win.addEventListener('online', listener);
            win.addEventListener('offline', listener);

            return () => {
                win.removeEventListener('online', listener);
                win.removeEventListener('offline', listener);
            };
        },
    };
}

export function useSnapshotPolling(options: PollingOptions): SnapshotPolling {
    const intervalMs = options.intervalMs ?? DEFAULT_INTERVAL_MS;
    const maxBackoffMs = options.maxBackoffMs ?? DEFAULT_MAX_BACKOFF_MS;
    const requestTimeoutMs =
        options.requestTimeoutMs ?? DEFAULT_REQUEST_TIMEOUT_MS;
    const jitter = options.jitter ?? Math.random;
    const now = options.now ?? Date.now;
    const fetcher: Fetcher =
        options.fetcher ?? ((input, init) => fetch(input, init));

    const snapshot = shallowRef<Snapshot | null>(options.initial);
    const status = ref<PollStatus>('idle');
    const online = ref(true);
    const failures = ref(0);
    const lastCheckedAt = ref<number | null>(null);

    let visibility: Signal | null = null;
    let connectivity: Signal | null = null;
    let etag: string | null = null;
    let timer: ReturnType<typeof setTimeout> | null = null;
    let running = false;
    let flight: AbortController | null = null;
    let unsubscribers: Array<() => void> = [];

    function visible(): boolean {
        return visibility === null || visibility.current();
    }

    function connected(): boolean {
        return connectivity === null || connectivity.current();
    }

    function clearTimer(): void {
        if (timer !== null) {
            clearTimeout(timer);
            timer = null;
        }
    }

    function schedule(delayMs: number): void {
        clearTimer();
        timer = setTimeout(() => {
            void poll();
        }, delayMs);
    }

    function nextDelay(): number {
        const base =
            failures.value === 0
                ? intervalMs
                : Math.min(intervalMs * 2 ** failures.value, maxBackoffMs);

        return Math.round(base * (0.9 + 0.2 * jitter()));
    }

    function markOffline(): void {
        online.value = false;
        status.value = 'offline';
    }

    function succeed(): void {
        failures.value = 0;
        online.value = true;
        status.value = 'live';
        lastCheckedAt.value = now();
    }

    function fail(): void {
        if (!running) {
            return;
        }

        failures.value += 1;
        online.value = connected();
        status.value = connected() ? 'error' : 'offline';
    }

    async function accept(response: Response): Promise<void> {
        if (response.status === 304 || response.status === 404) {
            succeed();

            return;
        }

        if (!response.ok) {
            fail();

            return;
        }

        const parsed = parseSnapshot(await response.json());

        if (parsed === null) {
            fail();

            return;
        }

        if (isNewer(parsed, snapshot.value)) {
            snapshot.value = parsed;
            etag = response.headers.get('ETag');
        }

        succeed();
    }

    async function fetchOnce(): Promise<void> {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), requestTimeoutMs);
        const headers: Record<string, string> = { Accept: 'application/json' };

        if (etag !== null) {
            headers['If-None-Match'] = etag;
        }

        flight = controller;

        try {
            await accept(
                await fetcher(options.endpoint, {
                    headers,
                    credentials: 'omit',
                    signal: controller.signal,
                }),
            );
        } catch {
            fail();
        } finally {
            clearTimeout(timeout);
            flight = null;
        }
    }

    async function poll(): Promise<void> {
        clearTimer();

        if (!running || flight !== null) {
            return;
        }

        if (!visible()) {
            return;
        }

        if (!connected()) {
            markOffline();
            schedule(intervalMs);

            return;
        }

        await fetchOnce();

        if (running) {
            schedule(nextDelay());
        }
    }

    function onVisibilityChange(): void {
        if (!running) {
            return;
        }

        if (visible()) {
            void poll();

            return;
        }

        clearTimer();
    }

    function onConnectivityChange(): void {
        if (!running) {
            return;
        }

        if (connected()) {
            void poll();

            return;
        }

        markOffline();
    }

    function start(): void {
        if (running) {
            return;
        }

        visibility = options.visibility ?? documentVisibility();
        connectivity = options.connectivity ?? browserConnectivity();
        running = true;
        unsubscribers = [
            visibility.subscribe(onVisibilityChange),
            connectivity.subscribe(onConnectivityChange),
        ];

        if (!connected()) {
            markOffline();
        }

        if (options.immediate === false) {
            schedule(intervalMs);

            return;
        }

        void poll();
    }

    function stop(): void {
        running = false;
        clearTimer();
        flight?.abort();

        for (const unsubscribe of unsubscribers) {
            unsubscribe();
        }

        unsubscribers = [];
    }

    async function refresh(): Promise<void> {
        await poll();
    }

    return {
        snapshot,
        status,
        online,
        failures,
        lastCheckedAt,
        start,
        stop,
        refresh,
    };
}
