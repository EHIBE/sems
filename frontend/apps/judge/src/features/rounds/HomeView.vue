<script setup lang="ts">
import {
    Alert,
    Badge,
    EmptyState,
    ErrorState,
    laneGridClasses,
    LaneList,
    LaneRow,
    SkeletonRows,
} from '@sems/ui';
import { ChevronRight, Lock } from 'lucide-vue-next';
import { computed, watch } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import { roundLabel, soleRoundTarget } from './present';
import { useRoundsStore } from './useRoundsStore';

const props = defineProps<{ list: boolean }>();

const rounds = useRoundsStore();
const router = useRouter();
const nextRoundId = computed(
    () => rounds.rounds.find((round) => !round.locked)?.id ?? null,
);

function reload(): void {
    void rounds.load();
}

watch(
    () => [rounds.status, rounds.rounds, props.list] as const,
    ([status, items, list]) => {
        if (status !== 'ready') {
            return;
        }

        const target = soleRoundTarget(list, items);

        if (target !== null) {
            void router.replace({
                name: 'round',
                params: { roundId: target },
            });
        }
    },
    { immediate: true },
);
</script>

<template>
    <AppFrame title="My rounds" :subtitle="rounds.event?.name">
        <div class="grid gap-5">
            <SkeletonRows
                v-if="rounds.status === 'loading' || rounds.status === 'idle'"
                :rows="4"
                label="Loading your rounds"
                data-testid="rounds-loading"
            />

            <ErrorState
                v-else-if="rounds.status === 'error'"
                title="Your rounds did not load"
                :description="rounds.message ?? undefined"
                action-label="Try again"
                @action="reload"
            />

            <template v-else>
                <Alert
                    v-if="rounds.fromCache"
                    tone="info"
                    data-testid="from-cache"
                >
                    This is the list saved on your device. It updates when you
                    are online.
                </Alert>

                <section
                    v-if="rounds.event !== null"
                    class="grid gap-3"
                    aria-labelledby="rounds-heading"
                >
                    <h2
                        id="rounds-heading"
                        class="text-xl font-extrabold tracking-tight break-words"
                    >
                        {{ rounds.event.name }}
                    </h2>

                    <LaneList
                        v-if="rounds.rounds.length > 0"
                        label="Judged rounds"
                        :class="laneGridClasses"
                    >
                        <LaneRow
                            v-for="round in rounds.rounds"
                            :key="round.id"
                            :as="RouterLink"
                            :to="{
                                name: 'round',
                                params: { roundId: round.id },
                            }"
                            :active="round.id === nextRoundId"
                            class="min-h-16"
                            :data-round="round.id"
                        >
                            <template #leading>
                                <span
                                    class="bg-plate text-plate-ink flex size-11 items-center justify-center rounded-sm text-xl font-extrabold tabular-nums"
                                    aria-hidden="true"
                                    >{{ round.sequence }}</span
                                >
                            </template>
                            <span class="block text-lg font-bold break-words">{{
                                round.name
                            }}</span>
                            <span class="text-fg-muted block text-base">{{
                                roundLabel(round)
                            }}</span>
                            <template #trailing>
                                <Badge
                                    v-if="round.locked"
                                    :icon="Lock"
                                    data-status="locked"
                                    >Locked</Badge
                                >
                                <Badge
                                    v-else
                                    :tone="
                                        round.id === nextRoundId
                                            ? 'accent'
                                            : 'neutral'
                                    "
                                    >Open</Badge
                                >
                                <ChevronRight
                                    aria-hidden="true"
                                    class="text-fg-muted size-6 shrink-0"
                                />
                            </template>
                        </LaneRow>
                    </LaneList>
                    <EmptyState
                        v-else
                        title="No judged rounds yet"
                        description="The event staff has not opened a judged round for you."
                    >
                        <template #instruction>
                            Check again in a moment, or ask the event staff.
                        </template>
                    </EmptyState>
                </section>
            </template>
        </div>
    </AppFrame>
</template>
