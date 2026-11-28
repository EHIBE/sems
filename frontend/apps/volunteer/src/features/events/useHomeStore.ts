import type { VolunteerBucket, Assignment } from '@sems/api-client';
import type { ReadSource } from '@sems/offline-queue';
import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import { describeFailure } from '../../shared/problems';
import type { OwnerRuntime } from '../../shared/runtime';
import { useSyncStore } from '../outbox/useSyncStore';
import { homeCards, type HomeCard } from './rounds';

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
    let generation = 0;

    const cards = computed<Record<VolunteerBucket, HomeCard[]>>(() => ({
        today: homeCards(buckets.value.today.items),
        upcoming: homeCards(buckets.value.upcoming.items),
        finished: homeCards(buckets.value.finished.items),
    }));

    const rehearsal = computed(() =>
        BUCKETS.some((bucket) =>
            buckets.value[bucket].items.some((item) => item.rehearsal),
        ),
    );

    function isCurrent(runtime: OwnerRuntime, mine: number): boolean {
        return mine === generation && sync.runtime === runtime;
    }

    async function load(bucket: VolunteerBucket): Promise<void> {
        const runtime = sync.runtime;

        if (runtime === null) {
            return;
        }

        const mine = generation;
        const previous = buckets.value[bucket];

        if (previous.status !== 'ready') {
            buckets.value[bucket] = { ...previous, status: 'loading' };
        }

        try {
            const loaded = await runtime.repo.assignments(bucket);

            if (!isCurrent(runtime, mine)) {
                return;
            }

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

            const ids = await runtime.schedule.changedIds();

            if (isCurrent(runtime, mine)) {
                changed.value = [...ids];
            }
        } catch (error) {
            if (!isCurrent(runtime, mine)) {
                return;
            }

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

        const mine = generation;

        refreshing.value = true;

        try {
            await Promise.all(BUCKETS.map((bucket) => load(bucket)));
        } finally {
            if (mine === generation) {
                refreshing.value = false;
            }
        }
    }

    async function acknowledge(eventId: number): Promise<void> {
        const runtime = sync.runtime;

        if (runtime === null) {
            return;
        }

        const mine = generation;

        await runtime.schedule.acknowledge(eventId);

        if (isCurrent(runtime, mine)) {
            changed.value = changed.value.filter((id) => id !== eventId);
        }
    }

    function reset(): void {
        generation += 1;
        buckets.value = { today: idle(), upcoming: idle(), finished: idle() };
        changed.value = [];
        active.value = 'today';
        refreshing.value = false;
    }

    return {
        buckets,
        active,
        changed,
        refreshing,
        cards,
        rehearsal,
        load,
        refreshAll,
        acknowledge,
        reset,
    };
});
