import type { ResultVersion } from '@trackbase/api-client';
import type { ReadSource } from '@trackbase/offline-queue';
import { defineStore } from 'pinia';
import { computed, ref, shallowRef } from 'vue';
import { describeFailure } from '../../shared/problems';
import { createChangeLookup } from '../events/changes';
import type { LoadStatus } from '../events/useHomeStore';
import { useSyncStore } from '../outbox/useSyncStore';
import { buildHistoryRows } from './rows';

export const useHistoryStore = defineStore('history', () => {
    const sync = useSyncStore();
    const versions = shallowRef<ResultVersion[]>([]);
    const nextCursor = ref<string | null>(null);
    const status = ref<LoadStatus>('idle');
    const source = ref<ReadSource | null>(null);
    const message = ref<string | null>(null);
    const loadingMore = ref(false);
    const lookup = shallowRef(createChangeLookup([], []));

    const rows = computed(() => buildHistoryRows(versions.value, lookup.value));

    async function load(): Promise<void> {
        const runtime = sync.runtime;

        if (runtime === null) {
            return;
        }

        if (status.value !== 'ready') {
            status.value = 'loading';
        }

        try {
            lookup.value = createChangeLookup(
                await runtime.repo.cachedEvents(),
                await runtime.repo.cachedAssignments(),
            );

            if (runtime.canFetch()) {
                const page = await runtime.repo.historyPage(null);

                await runtime.repo.storeVersions(page.items);
                versions.value = page.items;
                nextCursor.value = page.nextCursor;
                source.value = 'network';
            } else {
                versions.value = await runtime.repo.versions();
                nextCursor.value = null;
                source.value = 'cache';
            }

            status.value = 'ready';
            message.value = null;
        } catch (error) {
            const cached = await runtime.repo.versions().catch(() => []);

            if (cached.length > 0) {
                versions.value = cached;
                nextCursor.value = null;
                source.value = 'cache';
                status.value = 'ready';
                message.value = null;

                return;
            }

            status.value = 'error';
            message.value = describeFailure(error).message;
        }
    }

    async function loadMore(): Promise<void> {
        const runtime = sync.runtime;
        const cursor = nextCursor.value;

        if (runtime === null || cursor === null || loadingMore.value) {
            return;
        }

        loadingMore.value = true;

        try {
            const page = await runtime.repo.historyPage(cursor);

            await runtime.repo.storeVersions(page.items);
            versions.value = [...versions.value, ...page.items];
            nextCursor.value = page.nextCursor;
        } catch (error) {
            message.value = describeFailure(error).message;
        } finally {
            loadingMore.value = false;
        }
    }

    function reset(): void {
        versions.value = [];
        nextCursor.value = null;
        status.value = 'idle';
        source.value = null;
        message.value = null;
    }

    return {
        versions,
        nextCursor,
        status,
        source,
        message,
        loadingMore,
        rows,
        load,
        loadMore,
        reset,
    };
});
