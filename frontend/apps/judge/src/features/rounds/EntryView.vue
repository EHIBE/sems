<script setup lang="ts">
import { Alert, buttonVariants, cn, TeamChip } from '@sems/ui';
import { ArrowLeft, ArrowRight, ClipboardCheck } from 'lucide-vue-next';
import { computed, onBeforeUnmount, reactive, watch } from 'vue';
import { RouterLink } from 'vue-router';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import { cellKey } from '../scoring/cells';
import { describeScale, formatScore, scaleMaximum } from '../scoring/scale';
import ScoreField from '../scoring/ScoreField.vue';
import TotalMeter from '../scoring/TotalMeter.vue';
import PhaseNotice from './PhaseNotice.vue';
import { flowHeading, weightsNotice } from './present';
import SaveLine from './SaveLine.vue';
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
const isScoredOutOfWeight = computed(
    () =>
        round.round?.criteria.some(
            (criterion) => criterion.isScoredOutOfWeight,
        ) ?? false,
);
const weightsWarning = computed(() =>
    current.value === null ? null : weightsNotice(current.value.total),
);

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
        back-label="All entries"
    >
        <RoundGate :round-id="roundId">
            <div
                v-if="round.round !== null"
                class="grid gap-4 lg:grid-cols-[2fr_1fr] lg:items-start lg:gap-8"
                data-testid="entry-panes"
            >
                <Alert
                    v-if="current === null"
                    tone="warning"
                    class="lg:col-span-full"
                    title="This entry is not part of the round"
                >
                    Go back to the round and pick an entry from the list.
                </Alert>

                <template v-else>
                    <div
                        class="contents lg:grid lg:min-w-0 lg:gap-4"
                        data-pane="criteria"
                    >
                        <header class="border-lane grid gap-2 border-b pb-3">
                            <h2
                                class="text-fg flex flex-wrap items-center gap-x-3 gap-y-1 text-2xl leading-tight font-extrabold tracking-tight sm:text-3xl"
                            >
                                <TeamChip
                                    :code="current.entry.code"
                                    class="text-xl tracking-normal"
                                />
                                <span
                                    class="min-w-0 break-words"
                                    data-testid="entry-name"
                                    >{{ current.entry.name }}</span
                                >
                            </h2>
                            <p class="text-fg text-base sm:text-lg">
                                <span data-testid="entry-position"
                                    >Entry {{ current.position }} of
                                    {{ entries.length }}.</span
                                >
                                {{ ' ' }}
                                <span
                                    v-if="isScoredOutOfWeight"
                                    data-testid="entry-scale"
                                    >Scores from 0 in steps of
                                    {{
                                        formatScore(
                                            round.round.scale.stepT,
                                            round.round.scale,
                                        )
                                    }}.</span
                                >
                                <span v-else data-testid="entry-scale"
                                    >Scores from
                                    {{
                                        describeScale(round.round.scale)
                                    }}.</span
                                >
                            </p>
                            <p
                                v-if="isScoredOutOfWeight"
                                class="text-fg text-base font-semibold"
                                data-testid="entry-out-of"
                            >
                                Score each criterion out of its weight. The
                                total is the sum.
                            </p>
                            <p
                                v-else
                                class="text-fg text-base font-semibold"
                                data-testid="entry-out-of"
                            >
                                Score every criterion out of
                                {{ scaleMaximum(round.round.scale) }}, not out
                                of its weight. The app applies the weights for
                                you.
                            </p>
                        </header>

                        <Alert
                            v-if="weightsWarning !== null"
                            tone="warning"
                            data-testid="weights-notice"
                        >
                            {{ weightsWarning }}
                        </Alert>

                        <PhaseNotice :save-line="false" :cache-notice="false" />

                        <div
                            class="border-lane divide-lane grid divide-y border-b"
                            data-testid="criteria"
                        >
                            <ScoreField
                                v-for="criterion in round.round.criteria"
                                :key="`${entryId}:${criterion.id}`"
                                :criterion="criterion"
                                :value="valueOf(criterion.id)"
                                :disabled="readOnly"
                                @score="onScore(criterion.id, $event)"
                                @invalid="onInvalid(criterion.id, $event)"
                            />
                        </div>
                    </div>

                    <div
                        class="contents lg:sticky lg:top-24 lg:grid lg:min-w-0 lg:gap-4"
                        data-pane="total"
                    >
                        <TotalMeter :total="current.total" heading="Your total">
                            <SaveLine v-if="round.phase !== 'locked'" />
                        </TotalMeter>

                        <Alert v-if="hasInvalid" tone="warning">
                            One score is not valid yet. Fix it before you move
                            on.
                        </Alert>

                        <nav
                            :class="
                                next === null
                                    ? 'grid gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:grid-cols-1'
                                    : 'grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)] gap-3 lg:grid-cols-1'
                            "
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
                                    cn(
                                        buttonVariants({
                                            variant: 'secondary',
                                            size: 'lg',
                                        }),
                                        'px-3 text-base sm:px-6 sm:text-lg',
                                    )
                                "
                                data-testid="previous-entry"
                            >
                                <ArrowLeft
                                    aria-hidden="true"
                                    class="size-5 max-sm:hidden"
                                />
                                Previous entry
                            </RouterLink>
                            <span v-else-if="next !== null" class="lg:hidden" />
                            <RouterLink
                                v-if="next !== null"
                                :to="{
                                    name: 'entry',
                                    params: { roundId, entryId: next.entry.id },
                                }"
                                :class="
                                    cn(
                                        buttonVariants({
                                            variant: 'primary',
                                            size: 'lg',
                                        }),
                                        'px-3 text-base sm:px-6 sm:text-lg',
                                    )
                                "
                                data-testid="next-entry"
                            >
                                Next entry
                                <ArrowRight
                                    aria-hidden="true"
                                    class="size-5 max-sm:hidden"
                                />
                            </RouterLink>
                            <RouterLink
                                v-else
                                :to="{ name: 'review', params: { roundId } }"
                                :class="
                                    buttonVariants({
                                        variant: readOnly
                                            ? 'secondary'
                                            : 'primary',
                                        size: 'lg',
                                        block: true,
                                    })
                                "
                                data-testid="review-and-lock"
                            >
                                <ClipboardCheck
                                    aria-hidden="true"
                                    class="size-5"
                                />
                                {{
                                    readOnly
                                        ? flowHeading(round.flow)
                                        : 'Review and lock the round'
                                }}
                            </RouterLink>
                        </nav>
                    </div>
                </template>
            </div>
        </RoundGate>
    </AppFrame>
</template>
