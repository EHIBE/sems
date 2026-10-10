import type { ResultVersion } from '@trackbase/api-client';
import type { ReadSource } from '@trackbase/offline-queue';
import { defineStore } from 'pinia';
import { computed, ref, shallowRef } from 'vue';
import { describeFailure } from '../../shared/problems';
import type { OwnerRuntime } from '../../shared/runtime';
import { createChangeLookup } from '../events/changes';
import type { LoadStatus } from '../events/useHomeStore';
import { useSyncStore } from '../outbox/useSyncStore';
import { buildHistoryRows } from './rows';

interface FirstPage {
    versions: ResultVersion[];
    nextCursor: string | null;
    source: ReadSource;
}

export const useHistoryStore = defineStore('history', () => {
    const sync = useSyncStore();
    const versions = shallowRef<ResultVersion[]>([]);
    const nextCursor = ref<string | null>(null);
    const status = ref<LoadStatus>('idle');
    const source = ref<ReadSource | null>(null);
    const message = ref<string | null>(null);
    const loadingMore = ref(false);
    const lookup = shallowRef(createChangeLookup([], []));
    let generation = 0;

    const rows = computed(() => buildHistoryRows(versions.value, lookup.value));

    function isCurrent(runtime: OwnerRuntime, mine: number): boolean {
        return mine === generation && sync.runtime === runtime;
    }

    async function firstPage(
        runtime: OwnerRuntime,
        mine: number,
    ): Promise<FirstPage | null> {
        if (!runtime.canFetch()) {
            return {
                versions: await runtime.repo.versions(),
                nextCursor: null,
                source: 'cache',
            };
        }

        const page = await runtime.repo.historyPage(null);

        if (!isCurrent(runtime, mine)) {
            return null;
        }

        await runtime.repo.storeVersions(page.items);

        return {
            versions: page.items,
            nextCursor: page.nextCursor,
            source: 'network',
        };
    }

    async function load(): Promise<void> {
        const runtime = sync.runtime;

        if (runtime === null) {
            return;
        }

        const mine = generation;

        if (status.value !== 'ready') {
            status.value = 'loading';
        }

        try {
            const events = await runtime.repo.cachedEvents();
            const assignments = await runtime.repo.cachedAssignments();

            if (!isCurrent(runtime, mine)) {
                return;
            }

            lookup.value = createChangeLookup(events, assignments);

            const page = await firstPage(runtime, mine);

            if (page === null || !isCurrent(runtime, mine)) {
                return;
            }

            versions.value = page.versions;
            nextCursor.value = page.nextCursor;
            source.value = page.source;
            status.value = 'ready';
            message.value = null;
        } catch (error) {
            const cached = await runtime.repo.versions().catch(() => []);

            if (!isCurrent(runtime, mine)) {
                return;
            }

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

        const mine = generation;

        loadingMore.value = true;

        try {
            const page = await runtime.repo.historyPage(cursor);

            if (!isCurrent(runtime, mine)) {
                return;
            }

            await runtime.repo.storeVersions(page.items);

            if (!isCurrent(runtime, mine)) {
                return;
            }

            versions.value = [...versions.value, ...page.items];
            nextCursor.value = page.nextCursor;
        } catch (error) {
            if (isCurrent(runtime, mine)) {
                message.value = describeFailure(error).message;
            }
        } finally {
            if (mine === generation) {
                loadingMore.value = false;
            }
        }
    }

    function reset(): void {
        generation += 1;
        versions.value = [];
        nextCursor.value = null;
        status.value = 'idle';
        source.value = null;
        message.value = null;
        loadingMore.value = false;
        lookup.value = createChangeLookup([], []);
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
