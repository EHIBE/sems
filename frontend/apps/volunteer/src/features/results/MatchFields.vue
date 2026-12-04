<script setup lang="ts">
import { Button, FormField, Input, RadioGroup, TeamChip } from '@sems/ui';
import { Minus, Plus } from 'lucide-vue-next';
import { computed } from 'vue';
import type { MatchupSide } from '../events/rounds';
import type { EntryDraft } from './draft';
import {
    differsMessage,
    draftPeriodTotals,
    matchOutcome,
    maxPeriods,
    outcomeDiffers,
    periodName,
    periodRows,
    scoreLine as formatScoreLine,
    usesPeriods,
    walkoverSide,
    type MatchOutcome,
    type MatchSideNumber,
    type PeriodRule,
} from './match';
import type { DraftErrors } from './validation';

const props = defineProps<{
    sides: readonly MatchupSide[];
    drafts: readonly EntryDraft[];
    errors: DraftErrors;
    picked: boolean;
    periods: PeriodRule | null;
    sideLabels: { first: string; second: string };
}>();

const emit = defineEmits<{
    score: [side: MatchSideNumber, text: string];
    outcome: [outcome: MatchOutcome];
    walkover: [absent: MatchSideNumber | null];
    period: [side: MatchSideNumber, index: number, text: string];
    addPeriod: [];
    removePeriod: [];
}>();

function nameOf(side: MatchupSide | undefined): string {
    if (side === undefined) {
        return 'This side';
    }

    return side.code === null
        ? side.label
        : [side.code, side.name].filter((part) => part !== null).join(' ');
}

function codeOf(side: MatchupSide | undefined): string {
    return side?.code ?? side?.label ?? 'This side';
}

const rows = computed(() =>
    props.drafts.slice(0, 2).map((draft, index) => {
        const number: MatchSideNumber = index === 0 ? 1 : 2;

        return {
            number,
            draft,
            side: props.sides[index],
            name: nameOf(props.sides[index]),
        };
    }),
);
const absent = computed(() => walkoverSide(props.drafts));
const outcome = computed(() => matchOutcome(props.drafts));
const first = computed(() => nameOf(props.sides[0]));
const second = computed(() => nameOf(props.sides[1]));
const rule = computed(() =>
    usesPeriods(props.periods, props.drafts) ? props.periods : null,
);
const totals = computed(() =>
    rule.value === null ? null : draftPeriodTotals(rule.value, props.drafts),
);
const periodLines = computed(() => {
    const current = rule.value;

    if (current === null) {
        return [];
    }

    return Array.from(
        { length: periodRows(props.drafts) },
        (_value, index) => ({
            index,
            name: periodName(current, index),
            scores: rows.value.map(
                (row) => row.draft.periodScores?.[index] ?? '',
            ),
        }),
    );
});
const canAdd = computed(
    () =>
        rule.value !== null &&
        periodLines.value.length < maxPeriods(rule.value),
);
const canRemove = computed(() => periodLines.value.length > 1);
const nextName = computed(() =>
    rule.value === null ? '' : periodName(rule.value, periodLines.value.length),
);
const lastName = computed(() => periodLines.value.at(-1)?.name ?? '');
const scoreLine = computed(() =>
    totals.value === null || totals.value.problem !== null
        ? null
        : formatScoreLine([
              {
                  code: codeOf(props.sides[0]),
                  total: totals.value.firstTotal,
                  periods: [],
              },
              {
                  code: codeOf(props.sides[1]),
                  total: totals.value.secondTotal,
                  periods: [],
              },
          ]),
);
const derivedWinner = computed(() => {
    if (totals.value === null || totals.value.problem !== null) {
        return null;
    }

    if (totals.value.winnerSide === null) {
        return 'The scores make it a draw.';
    }

    return `The scores make ${totals.value.winnerSide === 1 ? first.value : second.value} the winner.`;
});
const periodsError = computed(() =>
    totals.value?.problem === null || totals.value === null
        ? null
        : (props.errors.form[0] ?? null),
);
const outcomeError = computed(() =>
    periodsError.value === null ? (props.errors.form[0] ?? null) : null,
);
const walkoverOptions = computed(() => [
    { value: 'none', label: 'Both sides played' },
    { value: '1', label: `${first.value} did not play (walkover)` },
    { value: '2', label: `${second.value} did not play (walkover)` },
]);
const outcomeOptions = computed(() => [
    { value: 'side_1', label: `${first.value} won` },
    { value: 'side_2', label: `${second.value} won` },
    { value: 'draw', label: 'Draw' },
]);
const winnerLine = computed(() =>
    absent.value === null
        ? null
        : `${absent.value === 1 ? second.value : first.value} wins by walkover.`,
);
const outcomeHint = computed(() => {
    if (props.periods !== null && outcomeDiffers(props.periods, props.drafts)) {
        return differsMessage(props.periods);
    }

    if (props.picked || outcome.value === null) {
        return undefined;
    }

    return rule.value === null
        ? 'Filled in from the higher score. Change it if the sheet says otherwise.'
        : `Filled in from the ${rule.value.settings.label.toLowerCase()} scores. Change it if the sheet says otherwise.`;
});

function pickWalkover(value: string | undefined): void {
    if (value === 'none') {
        emit('walkover', null);
    } else if (value === '1' || value === '2') {
        emit('walkover', value === '1' ? 1 : 2);
    }
}

function pickOutcome(value: string | undefined): void {
    if (value === 'side_1' || value === 'side_2' || value === 'draw') {
        emit('outcome', value);
    }
}
</script>

<template>
    <section
        class="grid gap-4"
        aria-labelledby="match-heading"
        data-testid="match-form"
    >
        <h2 id="match-heading" class="text-xl font-extrabold tracking-tight">
            Match
        </h2>
        <p class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <template v-for="(row, index) in rows" :key="row.number">
                <span v-if="index > 0" class="text-fg-muted text-base font-bold"
                    >vs</span
                >
                <TeamChip
                    v-if="row.side?.code"
                    :code="row.side.code"
                    :name="row.side.name ?? undefined"
                />
                <span v-else class="text-base font-bold">{{ row.name }}</span>
            </template>
        </p>
        <p class="text-fg-muted text-base" data-testid="side-labels">
            {{
                `${sideLabels.first} is ${first}. ${sideLabels.second} is ${second}.`
            }}
        </p>

        <FormField label="Did both sides play?" group>
            <RadioGroup
                :model-value="absent === null ? 'none' : String(absent)"
                :options="walkoverOptions"
                label="Did both sides play?"
                @update:model-value="pickWalkover"
            />
        </FormField>

        <p
            v-if="winnerLine !== null"
            class="text-base font-semibold"
            data-testid="walkover-line"
        >
            {{ winnerLine }}
        </p>

        <template v-else>
            <FormField
                v-if="rule !== null"
                :label="`${rule.settings.label} scores`"
                group
                :error="periodsError"
                data-testid="period-scores"
            >
                <table class="w-full border-collapse text-base">
                    <thead>
                        <tr class="border-lane border-b">
                            <th
                                scope="col"
                                class="text-fg-muted py-2 pr-2 text-left font-semibold"
                            >
                                {{ rule.settings.label }}
                            </th>
                            <th
                                v-for="row in rows"
                                :key="row.number"
                                scope="col"
                                class="px-1 py-2 text-left font-bold break-words"
                            >
                                {{ codeOf(row.side) }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="line in periodLines"
                            :key="line.index"
                            class="border-lane border-b"
                            :data-period="line.index + 1"
                        >
                            <th
                                scope="row"
                                class="py-2 pr-2 text-left font-semibold whitespace-nowrap"
                            >
                                {{ line.name }}
                            </th>
                            <td
                                v-for="row in rows"
                                :key="row.number"
                                class="px-1 py-2"
                            >
                                <FormField
                                    :label="`${line.name}, ${row.name}`"
                                    hide-label
                                >
                                    <Input
                                        :model-value="
                                            line.scores[row.number - 1] ?? ''
                                        "
                                        inputmode="numeric"
                                        autocomplete="off"
                                        maxlength="3"
                                        class="text-center font-extrabold tabular-nums"
                                        @update:model-value="
                                            emit(
                                                'period',
                                                row.number,
                                                line.index,
                                                $event,
                                            )
                                        "
                                    />
                                </FormField>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div class="flex flex-wrap gap-2">
                    <Button
                        v-if="canAdd"
                        variant="secondary"
                        @click="emit('addPeriod')"
                    >
                        <Plus aria-hidden="true" class="size-5" />
                        {{ `Add ${nextName}` }}
                    </Button>
                    <Button
                        v-if="canRemove"
                        variant="ghost"
                        @click="emit('removePeriod')"
                    >
                        <Minus aria-hidden="true" class="size-5" />
                        {{ `Remove ${lastName}` }}
                    </Button>
                </div>
                <p
                    v-if="scoreLine !== null"
                    class="grid gap-1"
                    aria-live="polite"
                    data-testid="score-line"
                >
                    <span
                        class="text-2xl font-extrabold tracking-tight tabular-nums"
                        >{{ scoreLine }}</span
                    >
                    <span class="text-base">{{ derivedWinner }}</span>
                </p>
            </FormField>

            <template v-else>
                <FormField
                    v-for="row in rows"
                    :key="row.number"
                    :label="`Score for ${row.name} (optional)`"
                    :error="errors.entries[row.draft.entryId]?.rawScore ?? null"
                >
                    <Input
                        :model-value="row.draft.rawScore"
                        inputmode="decimal"
                        autocomplete="off"
                        placeholder="Optional"
                        @update:model-value="emit('score', row.number, $event)"
                    />
                </FormField>
            </template>

            <FormField
                label="Who won?"
                group
                :hint="outcomeHint"
                :error="outcomeError"
            >
                <RadioGroup
                    :model-value="outcome ?? undefined"
                    :options="outcomeOptions"
                    label="Who won?"
                    @update:model-value="pickOutcome"
                />
            </FormField>
        </template>
    </section>
</template>
