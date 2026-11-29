<script setup lang="ts">
import { FormField, Input, RadioGroup, TeamChip } from '@sems/ui';
import { computed } from 'vue';
import type { MatchupSide } from '../events/rounds';
import type { EntryDraft } from './draft';
import {
    matchOutcome,
    walkoverSide,
    type MatchOutcome,
    type MatchSideNumber,
} from './match';
import type { DraftErrors } from './validation';

const props = defineProps<{
    sides: readonly MatchupSide[];
    drafts: readonly EntryDraft[];
    errors: DraftErrors;
    picked: boolean;
}>();

const emit = defineEmits<{
    score: [side: MatchSideNumber, text: string];
    outcome: [outcome: MatchOutcome];
    walkover: [absent: MatchSideNumber | null];
}>();

function nameOf(side: MatchupSide | undefined): string {
    if (side === undefined) {
        return 'This side';
    }

    return side.code === null
        ? side.label
        : [side.code, side.name].filter((part) => part !== null).join(' ');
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
const outcomeHint = computed(() =>
    !props.picked && outcome.value !== null
        ? 'Filled in from the higher score. Change it if the sheet says otherwise.'
        : undefined,
);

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

            <FormField
                label="Who won?"
                group
                :hint="outcomeHint"
                :error="errors.form[0] ?? null"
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
