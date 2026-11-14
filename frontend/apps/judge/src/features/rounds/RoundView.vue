<script setup lang="ts">
import { Badge, buttonVariants, EmptyState } from '@sems/ui';
import { ClipboardCheck, Lock } from 'lucide-vue-next';
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import { flowHeading } from './present';
import PhaseNotice from './PhaseNotice.vue';
import RoundGate from './RoundGate.vue';
import ScoreSheet from './ScoreSheet.vue';
import { useRoundStore } from './useRoundStore';
import { useRoundsStore } from './useRoundsStore';

defineProps<{ roundId: number }>();

const round = useRoundStore();
const rounds = useRoundsStore();

const progress = computed(() => round.progress);
const locked = computed(() => round.phase === 'locked');
const reviewIsNext = computed(
    () => !locked.value && (progress.value?.complete ?? false),
);
</script>

<template>
    <AppFrame
        :title="round.round?.name ?? 'Round'"
        :subtitle="rounds.event?.name"
        :back="{ name: 'home', query: { list: '1' } }"
    >
        <RoundGate :round-id="roundId">
            <div
                v-if="progress !== null && round.round !== null"
                class="grid gap-5"
            >
                <PhaseNotice :save-line="false" />

                <ScoreSheet v-if="progress.entries.length > 0" />
                <section
                    v-else
                    class="grid gap-2"
                    aria-labelledby="entries-heading"
                >
                    <h2
                        id="entries-heading"
                        class="text-xl font-extrabold tracking-tight"
                    >
                        Score sheet
                    </h2>
                    <EmptyState
                        title="No entries yet"
                        description="The event staff has not added entries to this round."
                    />
                </section>

                <div class="grid gap-3 lg:flex lg:items-center lg:justify-end">
                    <Badge
                        v-if="locked"
                        :icon="Lock"
                        data-status="locked"
                        class="w-fit"
                        >Locked</Badge
                    >
                    <RouterLink
                        :to="{
                            name: 'review',
                            params: { roundId: round.round.id },
                        }"
                        :class="
                            buttonVariants({
                                variant: reviewIsNext ? 'primary' : 'secondary',
                                size: 'lg',
                                block: true,
                            })
                        "
                        class="lg:w-auto lg:min-w-72"
                        data-testid="to-review"
                    >
                        <ClipboardCheck aria-hidden="true" class="size-5" />
                        {{ flowHeading(round.flow) }}
                    </RouterLink>
                </div>
            </div>
        </RoundGate>
    </AppFrame>
</template>
