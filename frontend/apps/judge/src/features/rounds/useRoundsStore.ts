import type { Unsubscribe } from '@trackbase/offline-queue';
import { useToasts } from '@trackbase/ui';
import { defineStore } from 'pinia';
import { computed, ref, shallowRef } from 'vue';
import { ROUND_POLL_MS } from '../../shared/config';
import { describeFailure } from '../../shared/problems';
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

    const event = computed(() => model.value?.event ?? null);
    const rounds = computed(() => model.value?.rounds ?? []);

    function announce(round: RoundSummary): void {
        toasts.push({
            tone: 'info',
            title: 'Round reopened',
            description: `COA reopened ${round.name}. You can edit your scores again.`,
        });
        void useRoundStore().onReopened(round.id);
    }

    async function load(): Promise<void> {
        const runtime = sync.runtime;

        if (runtime === null) {
            return;
        }

        if (model.value === null) {
            status.value = 'loading';
        }

        try {
            const loaded = await runtime.repo.assignments();
            const reopened =
                loaded.source === 'network'
                    ? reopenedRounds(model.value, loaded.value)
                    : [];

            model.value = loaded.value;
            fromCache.value = loaded.source === 'cache';
            message.value = null;
            status.value = 'ready';

            for (const round of reopened) {
                announce(round);
            }
        } catch (error) {
            message.value = describeFailure(error).message;

            if (model.value === null) {
                status.value = 'error';
            }
        }
    }

    function stop(): void {
        stopPolling?.();
        stopPolling = null;
        realtime.stop();
        realtime = NO_LINK;
        link.value = 'unavailable';
    }

    function start(assignmentId: number | null): void {
        stop();

        const runtime = sync.runtime;

        if (runtime === null) {
            return;
        }

        void load();

        stopPolling = services.env.scheduler.every(ROUND_POLL_MS, () => {
            if (services.env.visibility.isVisible() && runtime.canFetch()) {
                void load();
            }
        });

        if (assignmentId === null) {
            link.value = 'unavailable';

            return;
        }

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

    function reset(): void {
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
