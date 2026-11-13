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
const percent = computed(() => {
    const current = progress.value;

    return current === null || current.entries.length === 0
        ? 0
        : Math.round((current.completeEntries / current.entries.length) * 100);
});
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
                <PhaseNotice />

                <section class="grid gap-2" aria-labelledby="progress-heading">
                    <h2
                        id="progress-heading"
                        class="text-xl font-extrabold tracking-tight"
                    >
                        Your progress
                    </h2>
                    <div
                        role="progressbar"
                        aria-label="Entries scored"
                        aria-valuemin="0"
                        :aria-valuemax="progress.entries.length"
                        :aria-valuenow="progress.completeEntries"
                        :aria-valuetext="`${progress.completeEntries} of ${progress.entries.length} entries scored`"
                        class="bg-sunken border-lane h-3 overflow-hidden rounded-sm border"
                    >
                        <div
                            class="bg-fg h-full"
                            :style="{ width: `${percent}%` }"
                        />
                    </div>
                    <p class="text-lg font-bold" data-testid="progress-text">
                        {{ progress.completeEntries }} of
                        {{ progress.entries.length }} entries scored
                    </p>
                </section>

                <section class="grid gap-2" aria-labelledby="entries-heading">
                    <h2
                        id="entries-heading"
                        class="text-xl font-extrabold tracking-tight"
                    >
                        Score sheet: entries in order of performance
                    </h2>
                    <ScoreSheet v-if="progress.entries.length > 0" />
                    <EmptyState
                        v-else
                        title="No entries yet"
                        description="The event staff has not added entries to this round."
                    />
                </section>

                <div class="grid gap-3">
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
