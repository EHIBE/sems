<script setup lang="ts">
import {
    buttonVariants,
    DepartmentChip,
    EmptyState,
    LaneList,
    LaneRow,
    StatusBadge,
} from '@trackbase/ui';
import { ChevronRight, ClipboardCheck } from 'lucide-vue-next';
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import { flowHeading, entryStateLabel } from './present';
import PhaseNotice from './PhaseNotice.vue';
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
                        class="bg-sunken border-lane h-4 overflow-hidden rounded-sm border-2"
                    >
                        <div
                            class="bg-app-accent h-full"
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
                            :active="item.complete"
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
                            <DepartmentChip
                                :code="item.entry.code"
                                :name="item.entry.name"
                            />
                            <span
                                class="text-fg-muted block text-base"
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
                    <StatusBadge v-if="locked" status="locked" class="w-fit" />
                    <RouterLink
                        :to="{
                            name: 'review',
                            params: { roundId: round.round.id },
                        }"
                        :class="
                            buttonVariants({
                                variant: locked ? 'secondary' : 'primary',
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
