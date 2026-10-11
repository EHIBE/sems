import type { ResultVersion } from '@trackbase/api-client';
import { useToasts } from '@trackbase/ui';
import { defineStore } from 'pinia';
import { ref, shallowRef } from 'vue';
import { STATUS_POLL_MS } from '../../shared/config';
import type { OwnerRuntime } from '../../shared/runtime';
import { useServices } from '../../shared/services';
import { useSyncStore } from '../outbox/useSyncStore';
import {
    isScheduleMessage,
    startStatusFeed,
    type StatusFeed,
} from '../realtime/feed';
import type { LinkState } from '../realtime/link';
import { createChangeLookup, toastForChange } from './changes';
import type { StatusChange } from './statusSync';
import { useHomeStore } from './useHomeStore';

export const useStatusStore = defineStore('status', () => {
    const services = useServices();
    const sync = useSyncStore();
    const home = useHomeStore();
    const toasts = useToasts();
    const link = ref<LinkState>('connecting');
    const versions = shallowRef<ResultVersion[]>([]);
    const versionsLoaded = ref(false);
    const lastRefreshedAt = ref<number | null>(null);
    const refreshing = ref(false);
    const refreshFailed = ref(false);
    let feed: StatusFeed | null = null;
    let again = false;
    let generation = 0;

    function isCurrent(runtime: OwnerRuntime, mine: number): boolean {
        return mine === generation && sync.runtime === runtime;
    }

    async function readVersions(
        runtime: OwnerRuntime,
        mine: number,
    ): Promise<void> {
        const stored = await runtime.repo.versions();

        if (!isCurrent(runtime, mine)) {
            return;
        }

        versions.value = stored;
        versionsLoaded.value = true;
    }

    async function loadVersions(): Promise<void> {
        const runtime = sync.runtime;

        if (runtime === null) {
            return;
        }

        await readVersions(runtime, generation);
    }

    async function notify(
        runtime: OwnerRuntime,
        mine: number,
        changes: readonly StatusChange[],
    ): Promise<void> {
        if (changes.length === 0) {
            return;
        }

        const events = await runtime.repo.cachedEvents();
        const assignments = await runtime.repo.cachedAssignments();

        if (!isCurrent(runtime, mine)) {
            return;
        }

        const lookup = createChangeLookup(events, assignments);

        for (const change of changes) {
            const toast = toastForChange(change, lookup);

            if (toast !== null) {
                toasts.push(toast);
            }
        }
    }

    async function refresh(): Promise<void> {
        const runtime = sync.runtime;

        if (runtime === null || !sync.online) {
            return;
        }

        if (refreshing.value) {
            again = true;

            return;
        }

        const mine = generation;

        refreshing.value = true;

        try {
            const result = await runtime.statusSync.refresh();

            await notify(runtime, mine, result.changes);
            await readVersions(runtime, mine);

            if (isCurrent(runtime, mine)) {
                lastRefreshedAt.value = services.env.clock.now();
                refreshFailed.value = false;
            }
        } catch {
            if (isCurrent(runtime, mine)) {
                refreshFailed.value = true;
            }
        } finally {
            if (mine === generation) {
                refreshing.value = false;
            }
        }

        if (again && mine === generation) {
            again = false;
            await refresh();
        }
    }

    function stop(): void {
        feed?.stop();
        feed = null;
        link.value = 'connecting';
    }

    function start(userId: number): void {
        stop();
        feed = startStatusFeed({
            connector: services.connector,
            scheduler: services.env.scheduler,
            pollMs: STATUS_POLL_MS,
            userId,
            onSignal: (signal, payload) => {
                void refresh();

                if (signal !== 'message' || isScheduleMessage(payload)) {
                    void home.refreshAll();
                }
            },
            onState: (state) => {
                link.value = state;
            },
        });
    }

    function reset(): void {
        generation += 1;
        again = false;
        stop();
        versions.value = [];
        versionsLoaded.value = false;
        lastRefreshedAt.value = null;
        refreshing.value = false;
        refreshFailed.value = false;
    }

    return {
        link,
        versions,
        versionsLoaded,
        lastRefreshedAt,
        refreshing,
        refreshFailed,
        loadVersions,
        refresh,
        start,
        stop,
        reset,
    };
});
