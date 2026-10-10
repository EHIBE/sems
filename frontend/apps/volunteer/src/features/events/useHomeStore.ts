import type { VolunteerBucket, Assignment } from '@trackbase/api-client';
import type { ReadSource } from '@trackbase/offline-queue';
import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import { describeFailure } from '../../shared/problems';
import { useSyncStore } from '../outbox/useSyncStore';

export type LoadStatus = 'idle' | 'loading' | 'ready' | 'error';

export interface BucketState {
    status: LoadStatus;
    items: Assignment[];
    source: ReadSource | null;
    storedAt: number | null;
    message: string | null;
}

export const BUCKETS: readonly VolunteerBucket[] = [
    'today',
    'upcoming',
    'finished',
];

function idle(): BucketState {
    return {
        status: 'idle',
        items: [],
        source: null,
        storedAt: null,
        message: null,
    };
}

export const useHomeStore = defineStore('home', () => {
    const sync = useSyncStore();
    const buckets = ref<Record<VolunteerBucket, BucketState>>({
        today: idle(),
        upcoming: idle(),
        finished: idle(),
    });
    const active = ref<VolunteerBucket>('today');
    const changed = ref<number[]>([]);
    const refreshing = ref(false);

    const rehearsal = computed(() =>
        BUCKETS.some((bucket) =>
            buckets.value[bucket].items.some((item) => item.rehearsal),
        ),
    );

    async function load(bucket: VolunteerBucket): Promise<void> {
        const runtime = sync.runtime;

        if (runtime === null) {
            return;
        }

        const previous = buckets.value[bucket];

        if (previous.status !== 'ready') {
            buckets.value[bucket] = { ...previous, status: 'loading' };
        }

        try {
            const loaded = await runtime.repo.assignments(bucket);

            buckets.value[bucket] = {
                status: 'ready',
                items: loaded.value,
                source: loaded.source,
                storedAt: loaded.storedAt,
                message: null,
            };

            if (loaded.source === 'network') {
                await runtime.schedule.observe(loaded.value);
            }

            changed.value = [...(await runtime.schedule.changedIds())];
        } catch (error) {
            buckets.value[bucket] = {
                ...previous,
                status: 'error',
                message: describeFailure(error).message,
            };
        }
    }

    async function refreshAll(): Promise<void> {
        if (refreshing.value) {
            return;
        }

        refreshing.value = true;

        try {
            await Promise.all(BUCKETS.map((bucket) => load(bucket)));
        } finally {
            refreshing.value = false;
        }
    }

    async function acknowledge(eventId: number): Promise<void> {
        const runtime = sync.runtime;

        if (runtime === null) {
            return;
        }

        await runtime.schedule.acknowledge(eventId);
        changed.value = changed.value.filter((id) => id !== eventId);
    }

    function reset(): void {
        buckets.value = { today: idle(), upcoming: idle(), finished: idle() };
        changed.value = [];
        active.value = 'today';
    }

    return {
        buckets,
        active,
        changed,
        refreshing,
        rehearsal,
        load,
        refreshAll,
        acknowledge,
        reset,
    };
});
