import type { ResultVersion } from '@trackbase/api-client';
import { useToasts } from '@trackbase/ui';
import { defineStore } from 'pinia';
import { ref, shallowRef } from 'vue';
import { STATUS_POLL_MS } from '../../shared/config';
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

    async function loadVersions(): Promise<void> {
        const runtime = sync.runtime;

        if (runtime === null) {
            return;
        }

        versions.value = await runtime.repo.versions();
        versionsLoaded.value = true;
    }

    async function notify(changes: readonly StatusChange[]): Promise<void> {
        const runtime = sync.runtime;

        if (runtime === null || changes.length === 0) {
            return;
        }

        const lookup = createChangeLookup(
            await runtime.repo.cachedEvents(),
            await runtime.repo.cachedAssignments(),
        );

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

        refreshing.value = true;

        try {
            const result = await runtime.statusSync.refresh();

            await notify(result.changes);
            await loadVersions();
            lastRefreshedAt.value = services.env.clock.now();
            refreshFailed.value = false;
        } catch {
            refreshFailed.value = true;
        } finally {
            refreshing.value = false;
        }

        if (again) {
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
        stop();
        versions.value = [];
        versionsLoaded.value = false;
        lastRefreshedAt.value = null;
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
