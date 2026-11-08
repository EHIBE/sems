import { tabulatorInFull } from '../../shared/branding';
import type { Unsubscribe } from '@sems/offline-queue';
import { useToasts } from '@sems/ui';
import { defineStore } from 'pinia';
import { computed, ref, shallowRef } from 'vue';
import { ROUND_POLL_MS } from '../../shared/config';
import { describeFailure } from '../../shared/problems';
import type { OwnerRuntime } from '../../shared/runtime';
import { useServices } from '../../shared/services';
import { useSyncStore } from '../outbox/useSyncStore';
import { NO_LINK, type LinkState, type RealtimeLink } from '../realtime/types';
import type { AssignmentsModel, RoundSummary } from './model';
import { useRoundStore } from './useRoundStore';

export type RoundsStatus = 'idle' | 'loading' | 'ready' | 'error';

export function reopenedRounds(
    previous: AssignmentsModel | null,
    next: AssignmentsModel,
): RoundSummary[] {
    if (previous === null) {
        return [];
    }

    return next.rounds.filter((round) => {
        const before = previous.rounds.find(
            (candidate) => candidate.id === round.id,
        );

        return before !== undefined && before.locked && !round.locked;
    });
}

export const useRoundsStore = defineStore('rounds', () => {
    const services = useServices();
    const sync = useSyncStore();
    const toasts = useToasts();

    const status = ref<RoundsStatus>('idle');
    const model = shallowRef<AssignmentsModel | null>(null);
    const fromCache = ref(false);
    const message = ref<string | null>(null);
    const link = ref<LinkState>('unavailable');
    let stopPolling: Unsubscribe | null = null;
    let realtime: RealtimeLink = NO_LINK;
    let listening: number | null = null;
    let remember: ((assignmentId: number) => void) | null = null;
    let generation = 0;

    const event = computed(() => model.value?.event ?? null);
    const rounds = computed(() => model.value?.rounds ?? []);

    function announce(round: RoundSummary): void {
        toasts.push({
            tone: 'info',
            title: 'Round reopened',
            description: `The ${tabulatorInFull()} reopened ${round.name}. You can edit your scores again.`,
        });
        void useRoundStore().onReopened(round.id);
    }

    function isCurrent(runtime: OwnerRuntime, mine: number): boolean {
        return mine === generation && sync.runtime === runtime;
    }

    async function load(): Promise<void> {
        const runtime = sync.runtime;

        if (runtime === null) {
            return;
        }

        const mine = generation;

        if (model.value === null) {
            status.value = 'loading';
        }

        try {
            const loaded = await runtime.repo.assignments();

            if (!isCurrent(runtime, mine)) {
                return;
            }

            const reopened =
                loaded.source === 'network'
                    ? reopenedRounds(model.value, loaded.value)
                    : [];

            model.value = loaded.value;
            fromCache.value = loaded.source === 'cache';
            message.value = null;
            status.value = 'ready';

            if (
                loaded.source === 'network' &&
                listening !== null &&
                loaded.value.assignmentId !== listening
            ) {
                listen(loaded.value.assignmentId);
                remember?.(loaded.value.assignmentId);
            }

            for (const round of reopened) {
                announce(round);
            }
        } catch (error) {
            if (!isCurrent(runtime, mine)) {
                return;
            }

            message.value = describeFailure(error).message;

            if (model.value === null) {
                status.value = 'error';
            }
        }
    }

    function hangUp(): void {
        realtime.stop();
        realtime = NO_LINK;
        listening = null;
        link.value = 'unavailable';
    }

    function listen(assignmentId: number): void {
        hangUp();
        listening = assignmentId;
        realtime = services.connector(assignmentId, {
            onMessage: () => {
                void load();
            },
            onReconnect: () => {
                void load();
            },
            onState: (state) => {
                link.value = state;
            },
        });
    }

    function stop(): void {
        stopPolling?.();
        stopPolling = null;
        remember = null;
        hangUp();
    }

    function start(
        assignmentId: number,
        onAssignment: (assignmentId: number) => void,
    ): void {
        stop();

        const runtime = sync.runtime;

        if (runtime === null) {
            return;
        }

        remember = onAssignment;
        listen(assignmentId);
        void load();

        stopPolling = services.env.scheduler.every(ROUND_POLL_MS, () => {
            if (services.env.visibility.isVisible() && runtime.canFetch()) {
                void load();
            }
        });
    }

    function reset(): void {
        generation += 1;
        stop();
        status.value = 'idle';
        model.value = null;
        fromCache.value = false;
        message.value = null;
    }

    return {
        status,
        model,
        fromCache,
        message,
        link,
        event,
        rounds,
        load,
        start,
        stop,
        reset,
    };
});
