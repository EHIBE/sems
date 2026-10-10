import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { snapshotFixture } from './fixtures';
import {
    browserConnectivity,
    documentVisibility,
    useSnapshotPolling,
    type Fetcher,
    type PollingOptions,
    type Signal,
} from './useSnapshotPolling';

interface Switch extends Signal {
    set(next: boolean): void;
    listeners(): number;
}

function toggle(initial: boolean): Switch {
    let value = initial;
    const listeners = new Set<() => void>();

    return {
        current: () => value,
        subscribe: (listener) => {
            listeners.add(listener);

            return () => {
                listeners.delete(listener);
            };
        },
        set: (next) => {
            value = next;

            for (const listener of listeners) {
                listener();
            }
        },
        listeners: () => listeners.size,
    };
}

function answer(
    body: unknown,
    etag: string | null = null,
    status = 200,
): Response {
    const headers = new Headers({ 'Content-Type': 'application/json' });

    if (etag !== null) {
        headers.set('ETag', etag);
    }

    return new Response(JSON.stringify(body), { status, headers });
}

function unchanged(): Response {
    return new Response(null, { status: 304 });
}

function setup(fetcher: Fetcher, overrides: Partial<PollingOptions> = {}) {
    const visibility = toggle(true);
    const connectivity = toggle(true);
    const polling = useSnapshotPolling({
        endpoint: '/board/standings.json',
        initial: snapshotFixture({ version: 17 }),
        fetcher,
        visibility,
        connectivity,
        jitter: () => 0.5,
        ...overrides,
    });

    return { polling, visibility, connectivity };
}

async function advance(ms: number): Promise<void> {
    await vi.advanceTimersByTimeAsync(ms);
}

describe('useSnapshotPolling', () => {
    beforeEach(() => {
        vi.useFakeTimers();
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('asks at once, then every 30 seconds with the entity tag it was given', async () => {
        const fetcher = vi
            .fn<Fetcher>()
            .mockResolvedValueOnce(
                answer(snapshotFixture({ version: 18 }), '"v18-aaa"'),
            )
            .mockResolvedValue(unchanged());
        const { polling } = setup(fetcher);

        polling.start();
        await advance(0);

        expect(fetcher).toHaveBeenCalledTimes(1);
        expect(fetcher.mock.calls[0][0]).toBe('/board/standings.json');
        expect(fetcher.mock.calls[0][1].headers).toEqual({
            Accept: 'application/json',
        });
        expect(fetcher.mock.calls[0][1].credentials).toBe('omit');
        expect(polling.snapshot.value?.version).toBe(18);
        expect(polling.status.value).toBe('live');
        expect(polling.online.value).toBe(true);

        await advance(29_999);
        expect(fetcher).toHaveBeenCalledTimes(1);

        await advance(1);
        expect(fetcher).toHaveBeenCalledTimes(2);
        expect(fetcher.mock.calls[1][1].headers).toEqual({
            Accept: 'application/json',
            'If-None-Match': '"v18-aaa"',
        });
        expect(polling.snapshot.value?.version).toBe(18);
        expect(polling.status.value).toBe('live');

        polling.stop();
    });

    it('takes a newer document and keeps the one it has when nothing changed', async () => {
        const fetcher = vi
            .fn<Fetcher>()
            .mockResolvedValueOnce(unchanged())
            .mockResolvedValueOnce(
                answer(snapshotFixture({ version: 19 }), '"v19-bbb"'),
            );
        const { polling } = setup(fetcher);

        polling.start();
        await advance(0);
        expect(polling.snapshot.value?.version).toBe(17);

        await advance(30_000);
        expect(polling.snapshot.value?.version).toBe(19);

        polling.stop();
    });

    it('ignores an older document served by a stale cache and keeps asking with its own tag', async () => {
        const fetcher = vi
            .fn<Fetcher>()
            .mockResolvedValueOnce(
                answer(snapshotFixture({ version: 18 }), '"v18-aaa"'),
            )
            .mockResolvedValueOnce(
                answer(snapshotFixture({ version: 16 }), '"v16-zzz"'),
            )
            .mockResolvedValue(unchanged());
        const { polling } = setup(fetcher);

        polling.start();
        await advance(0);
        await advance(30_000);

        expect(polling.snapshot.value?.version).toBe(18);
        expect(polling.status.value).toBe('live');

        await advance(30_000);

        expect(fetcher.mock.calls[2][1].headers).toEqual({
            Accept: 'application/json',
            'If-None-Match': '"v18-aaa"',
        });

        polling.stop();
    });

    it('does not ask while the tab is hidden and asks at once when it is shown again', async () => {
        const fetcher = vi.fn<Fetcher>().mockResolvedValue(unchanged());
        const { polling, visibility } = setup(fetcher);
        visibility.set(false);

        polling.start();
        await advance(300_000);
        expect(fetcher).not.toHaveBeenCalled();

        visibility.set(true);
        await advance(0);
        expect(fetcher).toHaveBeenCalledTimes(1);

        visibility.set(false);
        await advance(300_000);
        expect(fetcher).toHaveBeenCalledTimes(1);

        polling.stop();
    });

    it('does not ask while offline, says so, and asks at once when the connection returns', async () => {
        const fetcher = vi.fn<Fetcher>().mockResolvedValue(unchanged());
        const { polling, connectivity } = setup(fetcher);
        connectivity.set(false);

        polling.start();
        await advance(120_000);

        expect(fetcher).not.toHaveBeenCalled();
        expect(polling.online.value).toBe(false);
        expect(polling.status.value).toBe('offline');
        expect(polling.snapshot.value?.version).toBe(17);

        connectivity.set(true);
        await advance(0);

        expect(fetcher).toHaveBeenCalledTimes(1);
        expect(polling.online.value).toBe(true);
        expect(polling.status.value).toBe('live');

        polling.stop();
    });

    it('goes offline when the connection drops between two polls', async () => {
        const fetcher = vi.fn<Fetcher>().mockResolvedValue(unchanged());
        const { polling, connectivity } = setup(fetcher);

        polling.start();
        await advance(0);
        connectivity.set(false);

        expect(polling.online.value).toBe(false);
        expect(polling.status.value).toBe('offline');

        polling.stop();
    });

    it('keeps the last data on a network error and backs off 60, 120, 240 and at most 300 seconds', async () => {
        const fetcher = vi
            .fn<Fetcher>()
            .mockRejectedValueOnce(new TypeError('Failed to fetch'))
            .mockRejectedValueOnce(new TypeError('Failed to fetch'))
            .mockRejectedValueOnce(new TypeError('Failed to fetch'))
            .mockRejectedValueOnce(new TypeError('Failed to fetch'))
            .mockResolvedValue(unchanged());
        const { polling } = setup(fetcher);

        polling.start();
        await advance(0);
        expect(fetcher).toHaveBeenCalledTimes(1);
        expect(polling.status.value).toBe('error');
        expect(polling.failures.value).toBe(1);
        expect(polling.snapshot.value?.version).toBe(17);

        await advance(59_999);
        expect(fetcher).toHaveBeenCalledTimes(1);
        await advance(1);
        expect(fetcher).toHaveBeenCalledTimes(2);

        await advance(119_999);
        expect(fetcher).toHaveBeenCalledTimes(2);
        await advance(1);
        expect(fetcher).toHaveBeenCalledTimes(3);

        await advance(239_999);
        expect(fetcher).toHaveBeenCalledTimes(3);
        await advance(1);
        expect(fetcher).toHaveBeenCalledTimes(4);
        expect(polling.failures.value).toBe(4);

        await advance(299_999);
        expect(fetcher).toHaveBeenCalledTimes(4);
        await advance(1);
        expect(fetcher).toHaveBeenCalledTimes(5);
        expect(polling.status.value).toBe('live');
        expect(polling.failures.value).toBe(0);
        expect(polling.snapshot.value?.version).toBe(17);

        await advance(29_999);
        expect(fetcher).toHaveBeenCalledTimes(5);
        await advance(1);
        expect(fetcher).toHaveBeenCalledTimes(6);

        polling.stop();
    });

    it('treats a server error and a document it cannot read as errors and keeps the last data', async () => {
        const fetcher = vi
            .fn<Fetcher>()
            .mockResolvedValueOnce(answer({ message: 'down' }, null, 503))
            .mockResolvedValueOnce(answer({ not: 'a snapshot' }))
            .mockResolvedValueOnce(new Response('<html>', { status: 200 }));
        const { polling } = setup(fetcher);

        polling.start();
        await advance(0);
        expect(polling.status.value).toBe('error');

        await advance(60_000);
        expect(polling.status.value).toBe('error');
        expect(polling.failures.value).toBe(2);

        await advance(120_000);
        expect(polling.failures.value).toBe(3);
        expect(polling.snapshot.value?.version).toBe(17);

        polling.stop();
    });

    it('treats not found as nothing released yet and not as an error', async () => {
        const fetcher = vi
            .fn<Fetcher>()
            .mockResolvedValue(answer({ message: 'none' }, null, 404));
        const { polling } = setup(fetcher, { initial: null });

        polling.start();
        await advance(0);

        expect(polling.status.value).toBe('live');
        expect(polling.failures.value).toBe(0);
        expect(polling.snapshot.value).toBeNull();

        polling.stop();
    });

    it('gives up on a request that hangs', async () => {
        const fetcher = vi.fn<Fetcher>().mockImplementation(
            (_input, init) =>
                new Promise<Response>((_resolve, reject) => {
                    init.signal?.addEventListener('abort', () => {
                        reject(new DOMException('Aborted', 'AbortError'));
                    });
                }),
        );
        const { polling } = setup(fetcher);

        polling.start();
        await advance(9_999);
        expect(polling.status.value).toBe('idle');

        await advance(1);
        expect(polling.status.value).toBe('error');
        expect(polling.snapshot.value?.version).toBe(17);

        polling.stop();
    });

    it('never has two requests in flight', async () => {
        let release: (response: Response) => void = () => undefined;
        const fetcher = vi.fn<Fetcher>().mockImplementation(
            () =>
                new Promise<Response>((resolve) => {
                    release = resolve;
                }),
        );
        const { polling } = setup(fetcher);

        polling.start();
        await advance(0);
        await polling.refresh();
        await advance(5_000);

        expect(fetcher).toHaveBeenCalledTimes(1);

        release(unchanged());
        await advance(0);

        expect(polling.status.value).toBe('live');

        polling.stop();
    });

    it('spreads the interval by up to ten percent either way', async () => {
        const early = vi.fn<Fetcher>().mockResolvedValue(unchanged());
        const first = setup(early, { jitter: () => 0 });
        first.polling.start();
        await advance(0);
        await advance(26_999);
        expect(early).toHaveBeenCalledTimes(1);
        await advance(1);
        expect(early).toHaveBeenCalledTimes(2);
        first.polling.stop();

        const late = vi.fn<Fetcher>().mockResolvedValue(unchanged());
        const second = setup(late, { jitter: () => 1 });
        second.polling.start();
        await advance(0);
        await advance(32_999);
        expect(late).toHaveBeenCalledTimes(1);
        await advance(1);
        expect(late).toHaveBeenCalledTimes(2);
        second.polling.stop();
    });

    it('waits one interval before the first request when told not to ask at once', async () => {
        const fetcher = vi.fn<Fetcher>().mockResolvedValue(unchanged());
        const { polling } = setup(fetcher, { immediate: false });

        polling.start();
        await advance(29_999);
        expect(fetcher).not.toHaveBeenCalled();

        await advance(1);
        expect(fetcher).toHaveBeenCalledTimes(1);

        polling.stop();
    });

    it('stops cleanly: no timer, no listener, and the request in flight is cancelled', async () => {
        const captured: { signal: AbortSignal | null | undefined } = {
            signal: null,
        };
        const fetcher = vi.fn<Fetcher>().mockImplementation((_input, init) => {
            captured.signal = init.signal;

            return new Promise<Response>(() => undefined);
        });
        const { polling, visibility, connectivity } = setup(fetcher);

        polling.start();
        await advance(0);
        expect(visibility.listeners()).toBe(1);
        expect(connectivity.listeners()).toBe(1);

        polling.stop();

        expect(captured.signal?.aborted).toBe(true);
        expect(visibility.listeners()).toBe(0);
        expect(connectivity.listeners()).toBe(0);

        await advance(600_000);
        expect(fetcher).toHaveBeenCalledTimes(1);
        expect(polling.status.value).not.toBe('error');
    });

    it('ignores a second start', async () => {
        const fetcher = vi.fn<Fetcher>().mockResolvedValue(unchanged());
        const { polling, visibility } = setup(fetcher);

        polling.start();
        polling.start();
        await advance(0);

        expect(fetcher).toHaveBeenCalledTimes(1);
        expect(visibility.listeners()).toBe(1);

        polling.stop();
    });

    it('records when it last heard from the server', async () => {
        const fetcher = vi.fn<Fetcher>().mockResolvedValue(unchanged());
        const { polling } = setup(fetcher, { now: () => 1_234 });

        expect(polling.lastCheckedAt.value).toBeNull();

        polling.start();
        await advance(0);

        expect(polling.lastCheckedAt.value).toBe(1_234);

        polling.stop();
    });
});

describe('browser adapters', () => {
    it('reads the visibility of a document and follows its changes', () => {
        const registered: Record<string, () => void> = {};
        const doc = {
            visibilityState: 'visible' as DocumentVisibilityState,
            addEventListener: (type: string, listener: () => void) => {
                registered[type] = listener;
            },
            removeEventListener: (type: string) => {
                delete registered[type];
            },
        };
        const signal = documentVisibility(doc as unknown as Document);
        let calls = 0;

        expect(signal.current()).toBe(true);

        const stop = signal.subscribe(() => {
            calls += 1;
        });
        doc.visibilityState = 'hidden';
        registered.visibilitychange();

        expect(signal.current()).toBe(false);
        expect(calls).toBe(1);

        stop();

        expect(registered.visibilitychange).toBeUndefined();
    });

    it('reads the connection of a window and follows both events', () => {
        const registered: Record<string, () => void> = {};
        const win = {
            navigator: { onLine: false },
            addEventListener: (type: string, listener: () => void) => {
                registered[type] = listener;
            },
            removeEventListener: (type: string) => {
                delete registered[type];
            },
        };
        const signal = browserConnectivity(win as unknown as Window);
        let calls = 0;

        expect(signal.current()).toBe(false);

        const stop = signal.subscribe(() => {
            calls += 1;
        });
        win.navigator.onLine = true;
        registered.online();
        registered.offline();

        expect(signal.current()).toBe(true);
        expect(calls).toBe(2);

        stop();

        expect(Object.keys(registered)).toEqual([]);
    });
});
