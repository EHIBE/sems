import {
    observeOutbox,
    summarize,
    type OutboxItem,
    type OutboxSnapshot,
    type PersistenceResult,
    type StorageReport,
    type SyncSummary,
    type Unsubscribe,
} from '@sems/offline-queue';
import type { SyncState } from '@sems/ui';
import { defineStore } from 'pinia';
import { computed, ref, shallowRef } from 'vue';
import { STORAGE_CHECK_MS } from '../../shared/config';
import type { OwnerRuntime } from '../../shared/runtime';
import { useServices } from '../../shared/services';
import { buildQueueRows } from './queueRows';

export const useSyncStore = defineStore('sync', () => {
    const services = useServices();
    const runtime = shallowRef<OwnerRuntime | null>(null);
    const snapshot = shallowRef<OutboxSnapshot | null>(null);
    const storage = shallowRef<StorageReport | null>(null);
    const persistence = ref<PersistenceResult | null>(null);
    const online = ref(services.env.online.isOnline());
    const suspended = ref(false);
    const failure = ref<string | null>(null);
    let stopObserving: Unsubscribe | null = null;
    let stopChecking: Unsubscribe | null = null;

    services.env.online.subscribe(() => {
        online.value = services.env.online.isOnline();
    });

    const items = computed(() => snapshot.value?.items ?? []);
    const rows = computed(() => buildQueueRows(items.value));
    const unsentRows = computed(() =>
        rows.value.filter((row) => row.state !== 'sent'),
    );
    const needsFixCount = computed(
        () => rows.value.filter((row) => row.state === 'needs_fix').length,
    );
    const lastSyncedAt = computed(() => snapshot.value?.lastSyncedAt ?? null);
    const engineSuspended = computed(
        () => suspended.value || snapshot.value?.paused === true,
    );
    const syncState = computed<SyncState>(() => {
        if (engineSuspended.value) {
            return 'paused';
        }

        if (!online.value) {
            return 'offline';
        }

        if (snapshot.value?.running === true) {
            return 'syncing';
        }

        return unsentRows.value.length > 0 ? 'pending' : 'synced';
    });
    const warnings = computed(() => storage.value?.warnings ?? []);

    async function refreshStorage(): Promise<void> {
        const current = runtime.value;

        if (current === null) {
            return;
        }

        try {
            storage.value = await current.guard.check();
        } catch {
            storage.value = null;
        }
    }

    function stopWatching(): void {
        stopObserving?.();
        stopChecking?.();
        stopObserving = null;
        stopChecking = null;
    }

    function detach(): void {
        stopWatching();
        runtime.value?.engine.stop();
        runtime.value = null;
        snapshot.value = null;
        storage.value = null;
        suspended.value = false;
    }

    function resume(): void {
        const current = runtime.value;

        if (current === null) {
            return;
        }

        suspended.value = false;
        current.engine.start();
        current.engine.resume();
    }

    function attach(
        owner: string,
        eventId: number,
        sync: boolean,
    ): OwnerRuntime {
        const current = runtime.value;

        if (current !== null && current.owner === owner) {
            if (sync) {
                resume();
            }

            return current;
        }

        detach();

        const created = services.createRuntime(owner, eventId);

        runtime.value = created;
        stopObserving = observeOutbox(created.engine, {
            onSnapshot: (next) => {
                snapshot.value = next;
                void refreshStorage();
            },
            onError: () => {
                failure.value =
                    'The unsent scores on this device could not be read.';
            },
        });
        stopChecking = services.env.scheduler.every(STORAGE_CHECK_MS, () => {
            void refreshStorage();
        });
        suspended.value = !sync;

        if (sync) {
            created.engine.start();
        }

        return created;
    }

    function suspend(): void {
        runtime.value?.engine.stop();
        suspended.value = true;
    }

    function note(item: OutboxItem): void {
        const current = snapshot.value;
        const others =
            current === null
                ? []
                : current.items.filter(
                      (candidate) => candidate.uuid !== item.uuid,
                  );
        const merged = [...others, item].sort(
            (left, right) => left.seq - right.seq,
        );

        snapshot.value = {
            items: merged,
            summary: summarize(merged),
            paused: current?.paused ?? false,
            running: current?.running ?? false,
            lastSyncedAt: current?.lastSyncedAt ?? null,
        };
    }

    async function syncNow(): Promise<SyncSummary | null> {
        const current = runtime.value;

        if (current === null) {
            return null;
        }

        return current.engine.syncNow();
    }

    async function requestPersistence(): Promise<void> {
        const current = runtime.value;

        if (current === null) {
            return;
        }

        try {
            persistence.value = await current.guard.requestPersistence();
        } catch {
            persistence.value = 'unsupported';
        }
    }

    return {
        runtime,
        snapshot,
        storage,
        persistence,
        online,
        suspended,
        failure,
        items,
        rows,
        unsentRows,
        needsFixCount,
        lastSyncedAt,
        syncState,
        warnings,
        attach,
        detach,
        suspend,
        resume,
        note,
        syncNow,
        refreshStorage,
        requestPersistence,
    };
});
