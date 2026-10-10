<script setup lang="ts">
import {
    buttonVariants,
    Card,
    DepartmentChip,
    EmptyState,
    StatusBadge,
} from '@trackbase/ui';
import { ChevronRight } from 'lucide-vue-next';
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
                class="grid gap-4"
            >
                <PhaseNotice />

                <section class="grid gap-2" aria-labelledby="progress-heading">
                    <h2 id="progress-heading" class="text-xl font-semibold">
                        Your progress
                    </h2>
                    <div
                        role="progressbar"
                        aria-label="Entries scored"
                        aria-valuemin="0"
                        :aria-valuemax="progress.entries.length"
                        :aria-valuenow="progress.completeEntries"
                        :aria-valuetext="`${progress.completeEntries} of ${progress.entries.length} entries scored`"
                        class="bg-sunken h-3 overflow-hidden rounded-full"
                    >
                        <div
                            class="bg-primary h-full rounded-full"
                            :style="{ width: `${percent}%` }"
                        />
                    </div>
                    <p class="text-base" data-testid="progress-text">
                        {{ progress.completeEntries }} of
                        {{ progress.entries.length }} entries scored
                    </p>
                </section>

                <section class="grid gap-2" aria-labelledby="entries-heading">
                    <h2 id="entries-heading" class="text-xl font-semibold">
                        Entries in order of performance
                    </h2>
                    <ol
                        v-if="progress.entries.length > 0"
                        class="grid gap-3"
                        aria-label="Entries"
                    >
                        <li
                            v-for="item in progress.entries"
                            :key="item.entry.id"
                            :data-entry="item.entry.id"
                        >
                            <RouterLink
                                :to="{
                                    name: 'entry',
                                    params: {
                                        roundId: round.round.id,
                                        entryId: item.entry.id,
                                    },
                                }"
                                class="rounded-card border-border-subtle bg-surface-raised text-fg shadow-card hover:bg-sunken flex min-h-16 items-center gap-3 border p-4"
                            >
                                <span
                                    class="bg-sunken text-fg-muted flex size-10 shrink-0 items-center justify-center rounded-full text-lg font-bold"
                                    aria-hidden="true"
                                    >{{ item.position }}</span
                                >
                                <span class="grid min-w-0 flex-1 gap-1">
                                    <DepartmentChip
                                        :code="item.entry.code"
                                        :name="item.entry.name"
                                    />
                                    <span
                                        class="text-fg-muted text-base"
                                        data-testid="entry-state"
                                        >{{ entryStateLabel(item) }}</span
                                    >
                                </span>
                                <ChevronRight
                                    aria-hidden="true"
                                    class="text-fg-muted size-6 shrink-0"
                                />
                            </RouterLink>
                        </li>
                    </ol>
                    <EmptyState
                        v-else
                        title="No entries yet"
                        description="The event staff has not added entries to this round."
                    />
                </section>

                <Card>
                    <div class="flex flex-wrap items-center gap-3">
                        <StatusBadge v-if="locked" status="locked" />
                        <RouterLink
                            :to="{
                                name: 'review',
                                params: { roundId: round.round.id },
                            }"
                            :class="
                                buttonVariants({
                                    variant: 'primary',
                                    size: 'lg',
                                    block: true,
                                })
                            "
                            data-testid="to-review"
                        >
                            {{ flowHeading(round.flow) }}
                        </RouterLink>
                    </div>
                </Card>
            </div>
        </RoundGate>
    </AppFrame>
</template>
