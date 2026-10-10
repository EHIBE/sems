import type { Assignment, VolunteerEvent } from '@trackbase/api-client';
import type { ReadSource } from '@trackbase/offline-queue';
import { defineStore } from 'pinia';
import { ref } from 'vue';
import { describeFailure, type FailureKind } from '../../shared/problems';
import { useSyncStore } from '../outbox/useSyncStore';
import type { LoadStatus } from './useHomeStore';

export interface EventState {
    status: LoadStatus;
    event: VolunteerEvent | null;
    assignment: Assignment | null;
    source: ReadSource | null;
    storedAt: number | null;
    message: string | null;
    kind: FailureKind | null;
}

function blank(): EventState {
    return {
        status: 'idle',
        event: null,
        assignment: null,
        source: null,
        storedAt: null,
        message: null,
        kind: null,
    };
}

export const useEventStore = defineStore('event', () => {
    const sync = useSyncStore();
    const byId = ref<Record<number, EventState>>({});

    function stateOf(eventId: number): EventState {
        return byId.value[eventId] ?? blank();
    }

    async function load(eventId: number): Promise<void> {
        const runtime = sync.runtime;

        if (runtime === null) {
            return;
        }

        const previous = stateOf(eventId);

        if (previous.status !== 'ready') {
            byId.value[eventId] = { ...previous, status: 'loading' };
        }

        try {
            const loaded = await runtime.repo.event(eventId);
            const assignments = await runtime.repo.cachedAssignments();

            byId.value[eventId] = {
                status: 'ready',
                event: loaded.value,
                assignment:
                    assignments.find((item) => item.id === eventId) ?? null,
                source: loaded.source,
                storedAt: loaded.storedAt,
                message: null,
                kind: null,
            };
        } catch (error) {
            const failure = describeFailure(error);

            byId.value[eventId] = {
                ...previous,
                status: 'error',
                message: failure.message,
                kind: failure.kind,
            };
        }
    }

    function reset(): void {
        byId.value = {};
    }

    return { byId, stateOf, load, reset };
});
