import { summarize } from './outbox';
import type { OutboxSummary } from './outbox';
import type { SyncEngine } from './sync-engine';
import type { OutboxItem, Unsubscribe } from './types';

export interface OutboxSnapshot {
    readonly items: readonly OutboxItem[];
    readonly summary: OutboxSummary;
    readonly paused: boolean;
    readonly running: boolean;
    readonly lastSyncedAt: number | null;
}

export interface ObserveOptions {
    readonly onSnapshot: (snapshot: OutboxSnapshot) => void;
    readonly onError: (error: unknown) => void;
}

export function observeOutbox(
    engine: SyncEngine,
    options: ObserveOptions,
): Unsubscribe {
    let active = true;
    let loading = false;
    let dirty = false;

    async function load(): Promise<void> {
        if (loading) {
            dirty = true;

            return;
        }

        loading = true;

        try {
            do {
                dirty = false;
                const items = await engine.outbox.list();
                const state = engine.getState();

                if (active) {
                    options.onSnapshot({
                        items,
                        summary: summarize(items),
                        paused: state.paused,
                        running: state.running,
                        lastSyncedAt: state.lastSyncedAt,
                    });
                }
            } while (dirty && active);
        } finally {
            loading = false;
        }
    }

    function refresh(): void {
        load().catch((error: unknown) => {
            if (active) {
                options.onError(error);
            }
        });
    }

    const stop = engine.subscribe((event) => {
        switch (event.type) {
            case 'item-changed':
            case 'item-removed':
            case 'run-finished':
            case 'paused-unauthenticated':
            case 'resumed':
                refresh();

                return;
            case 'run-started':
            case 'transport-error':
            case 'sync-error':
                return;
        }
    });

    refresh();

    return () => {
        active = false;
        stop();
    };
}
