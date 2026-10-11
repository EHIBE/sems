<script setup lang="ts">
import { Alert, buttonVariants, DepartmentChip } from '@trackbase/ui';
import { ArrowLeft, ArrowRight, ClipboardCheck } from 'lucide-vue-next';
import { computed, onBeforeUnmount, reactive, watch } from 'vue';
import { RouterLink } from 'vue-router';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import { cellKey } from '../scoring/cells';
import { describeScale } from '../scoring/scale';
import ScoreField from '../scoring/ScoreField.vue';
import TotalMeter from '../scoring/TotalMeter.vue';
import PhaseNotice from './PhaseNotice.vue';
import RoundGate from './RoundGate.vue';
import { useRoundStore } from './useRoundStore';
import { useRoundsStore } from './useRoundsStore';

const props = defineProps<{ roundId: number; entryId: number }>();

const round = useRoundStore();
const rounds = useRoundsStore();
const invalid = reactive(new Set<number>());

const entries = computed(() => round.progress?.entries ?? []);
const position = computed(() =>
    entries.value.findIndex((item) => item.entry.id === props.entryId),
);
const current = computed(() =>
    position.value < 0 ? null : (entries.value[position.value] ?? null),
);
const previous = computed(() =>
    position.value > 0 ? (entries.value[position.value - 1] ?? null) : null,
);
const next = computed(() =>
    position.value >= 0 ? (entries.value[position.value + 1] ?? null) : null,
);
const hasInvalid = computed(() => invalid.size > 0);
const readOnly = computed(() => !round.editable);

function valueOf(criterionId: number): number | null {
    return round.values[cellKey(props.entryId, criterionId)] ?? null;
}

function onScore(criterionId: number, thousandths: number): void {
    round.setScore(props.entryId, criterionId, thousandths);
}

function onInvalid(criterionId: number, isInvalid: boolean): void {
    if (isInvalid) {
        invalid.add(criterionId);
    } else {
        invalid.delete(criterionId);
    }
}

watch(
    () => props.entryId,
    () => {
        invalid.clear();
    },
);

onBeforeUnmount(() => {
    void round.flush();
});
</script>

<template>
    <AppFrame
        :title="round.round?.name ?? 'Score entry'"
        :subtitle="rounds.event?.name"
        :back="{ name: 'round', params: { roundId } }"
    >
        <RoundGate :round-id="roundId">
            <div v-if="round.round !== null" class="grid gap-4">
                <Alert
                    v-if="current === null"
                    tone="warning"
                    title="This entry is not part of the round"
                >
                    Go back to the round and pick an entry from the list.
                </Alert>

                <template v-else>
                    <header
                        class="border-lane flex items-center gap-3 border-b-2 pb-4"
                    >
                        <span
                            class="bg-plate text-plate-ink flex size-14 shrink-0 items-center justify-center rounded-sm text-2xl font-extrabold tabular-nums"
                            aria-hidden="true"
                            >{{ current.position }}</span
                        >
                        <div class="grid min-w-0 gap-1">
                            <p
                                class="text-fg text-lg font-bold break-words"
                                data-testid="entry-position"
                            >
                                Entry {{ current.position }} of
                                {{ entries.length }}
                            </p>
                            <DepartmentChip
                                :code="current.entry.code"
                                :name="current.entry.name"
                            />
                            <p class="text-fg-muted text-base">
                                Score {{ describeScale(round.round.scale) }}.
                            </p>
                        </div>
                    </header>

                    <PhaseNotice />

                    <div
                        class="grid gap-4 md:grid-cols-[minmax(0,1fr)_16rem] md:items-start md:gap-6"
                    >
                        <div class="grid gap-4" data-testid="criteria">
                            <ScoreField
                                v-for="criterion in round.round.criteria"
                                :key="`${entryId}:${criterion.id}`"
                                :criterion="criterion"
                                :scale="round.round.scale"
                                :value="valueOf(criterion.id)"
                                :disabled="readOnly"
                                @score="onScore(criterion.id, $event)"
                                @invalid="onInvalid(criterion.id, $event)"
                            />
                        </div>

                        <TotalMeter
                            :total="current.total"
                            heading="Your weighted total for this entry"
                            class="md:sticky md:top-24"
                        />
                    </div>

                    <Alert v-if="hasInvalid" tone="warning">
                        One score is not valid yet. Fix it before you move on.
                    </Alert>

                    <nav
                        class="grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)] gap-3"
                        aria-label="Entries"
                    >
                        <RouterLink
                            v-if="previous !== null"
                            :to="{
                                name: 'entry',
                                params: {
                                    roundId,
                                    entryId: previous.entry.id,
                                },
                            }"
                            :class="
                                buttonVariants({
                                    variant: 'secondary',
                                    size: 'lg',
                                })
                            "
                            data-testid="previous-entry"
                        >
                            <ArrowLeft aria-hidden="true" class="size-5" />
                            Back
                        </RouterLink>
                        <span v-else />
                        <RouterLink
                            v-if="next !== null"
                            :to="{
                                name: 'entry',
                                params: { roundId, entryId: next.entry.id },
                            }"
                            :class="
                                buttonVariants({
                                    variant: 'primary',
                                    size: 'lg',
                                })
                            "
                            data-testid="next-entry"
                        >
                            Next
                            <ArrowRight aria-hidden="true" class="size-5" />
                        </RouterLink>
                        <RouterLink
                            v-else
                            :to="{ name: 'review', params: { roundId } }"
                            :class="
                                buttonVariants({
                                    variant: 'primary',
                                    size: 'lg',
                                })
                            "
                            data-testid="to-review"
                        >
                            Review
                            <ClipboardCheck aria-hidden="true" class="size-5" />
                        </RouterLink>
                    </nav>

                    <RouterLink
                        :to="{ name: 'review', params: { roundId } }"
                        :class="
                            buttonVariants({
                                variant: 'secondary',
                                size: 'lg',
                                block: true,
                            })
                        "
                        data-testid="review-and-lock"
                    >
                        Review and lock the round
                    </RouterLink>
                </template>
            </div>
        </RoundGate>
    </AppFrame>
</template>
