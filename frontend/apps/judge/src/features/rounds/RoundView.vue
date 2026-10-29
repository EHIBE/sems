<script setup lang="ts">
import {
    Badge,
    buttonVariants,
    DepartmentChip,
    EmptyState,
    LaneList,
    LaneRow,
} from '@sems/ui';
import { ChevronRight, ClipboardCheck, Lock } from 'lucide-vue-next';
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import { flowHeading, entryStateLabel } from './present';
import PhaseNotice from './PhaseNotice.vue';
import { nextIncompleteEntry } from './progress';
import RoundGate from './RoundGate.vue';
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
const nextEntryId = computed(() => {
    const current = progress.value;

    if (current === null || !round.editable) {
        return null;
    }

    return nextIncompleteEntry(current)?.entry.id ?? null;
});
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
                        Entries in order of performance
                    </h2>
                    <LaneList
                        v-if="progress.entries.length > 0"
                        as="ol"
                        label="Entries"
                    >
                        <LaneRow
                            v-for="item in progress.entries"
                            :key="item.entry.id"
                            :as="RouterLink"
                            :to="{
                                name: 'entry',
                                params: {
                                    roundId: round.round.id,
                                    entryId: item.entry.id,
                                },
                            }"
                            :active="item.entry.id === nextEntryId"
                            class="min-h-16"
                            :data-entry="item.entry.id"
                        >
                            <template #leading>
                                <span
                                    class="bg-plate text-plate-ink flex size-11 items-center justify-center rounded-sm text-xl font-extrabold tabular-nums"
                                    aria-hidden="true"
                                    >{{ item.position }}</span
                                >
                            </template>
                            <span
                                class="flex flex-wrap items-center gap-x-2 gap-y-1"
                            >
                                <DepartmentChip :code="item.entry.code" />
                                <span class="text-lg font-bold break-words">{{
                                    item.entry.name
                                }}</span>
                            </span>
                            <span
                                class="text-fg block pt-1 text-base"
                                data-testid="entry-state"
                                >{{ entryStateLabel(item) }}</span
                            >
                            <template #trailing>
                                <ChevronRight
                                    aria-hidden="true"
                                    class="text-fg-muted size-6 shrink-0"
                                />
                            </template>
                        </LaneRow>
                    </LaneList>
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
