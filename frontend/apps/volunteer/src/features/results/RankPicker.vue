<script setup lang="ts">
import type { EventEntry } from '@trackbase/api-client';
import {
    DepartmentChip,
    FormField,
    LaneList,
    LaneRow,
    RankPlate,
} from '@trackbase/ui';
import { computed } from 'vue';
import { ordinal } from '../../shared/format';
import type { EntryDraft } from './draft';
import { competingEntries, rankOptions } from './ranking';
import { describeRanking } from './rankSummary';
import type { EntryErrors } from './validation';

const props = defineProps<{
    entries: readonly EventEntry[];
    drafts: readonly EntryDraft[];
    errors: Record<number, EntryErrors>;
    serverErrors: Record<number, string[]>;
}>();

const emit = defineEmits<{
    rank: [entryId: number, rank: number | null];
}>();

const ranks = computed(() => rankOptions(props.drafts.length));
const rows = computed(() => {
    const competing = new Set(
        competingEntries(props.drafts).map((draft) => draft.entryId),
    );

    return props.entries
        .filter((entry) => competing.has(entry.id))
        .map((entry) => ({
            entry,
            rank:
                props.drafts.find((draft) => draft.entryId === entry.id)
                    ?.rank ?? null,
        }));
});
const usedByOthers = computed(() => {
    const used = new Map<number, number[]>();

    for (const row of rows.value) {
        if (row.rank !== null) {
            used.set(row.rank, [...(used.get(row.rank) ?? []), row.entry.id]);
        }
    }

    return used;
});
const summary = computed(() => describeRanking(props.drafts));

function pick(entryId: number, rank: number, current: number | null): void {
    emit('rank', entryId, current === rank ? null : rank);
}

function sharedWithOther(entryId: number, rank: number): boolean {
    const holders = usedByOthers.value.get(rank) ?? [];

    return holders.some((id) => id !== entryId);
}

function messageOf(entryId: number): string | null {
    return (
        props.errors[entryId]?.rank ?? props.serverErrors[entryId]?.[0] ?? null
    );
}
</script>

<template>
    <div class="grid gap-3">
        <p
            class="text-base font-semibold"
            :class="summary.tone === 'warning' ? 'text-warning-ink' : 'text-fg'"
            data-testid="rank-summary"
            role="status"
        >
            {{ summary.text }}
        </p>
        <LaneList label="Pick a rank for each entry">
            <LaneRow
                v-for="row in rows"
                :key="row.entry.id"
                :data-entry="row.entry.id"
                :active="messageOf(row.entry.id) !== null"
                class="items-start"
            >
                <FormField
                    :label="`Rank for ${row.entry.department_code} ${row.entry.team_name}`"
                    hide-label
                    group
                    :error="messageOf(row.entry.id)"
                    class="py-1"
                >
                    <span class="flex flex-wrap items-center gap-2">
                        <RankPlate v-if="row.rank !== null" :rank="row.rank" />
                        <DepartmentChip
                            :code="row.entry.department_code"
                            :name="row.entry.team_name"
                        />
                    </span>
                    <span class="text-fg-muted text-base">
                        <template v-if="row.rank === null"
                            >Pick a rank</template
                        >
                        <template v-else>
                            Rank {{ ordinal(row.rank) }}
                        </template>
                    </span>
                    <div
                        role="radiogroup"
                        :aria-label="`Rank for ${row.entry.department_code} ${row.entry.team_name}`"
                        class="flex flex-wrap gap-2"
                    >
                        <button
                            v-for="rank in ranks"
                            :key="rank"
                            type="button"
                            role="radio"
                            :aria-checked="row.rank === rank"
                            :data-rank-option="rank"
                            :class="[
                                'rounded-control min-h-14 min-w-14 cursor-pointer border-2 px-3 text-xl font-extrabold tabular-nums transition-colors duration-120',
                                row.rank === rank
                                    ? 'border-app-accent-edge bg-app-accent text-app-accent-ink'
                                    : sharedWithOther(row.entry.id, rank)
                                      ? 'border-border bg-sunken text-fg'
                                      : 'border-border bg-surface-raised text-fg hover:bg-sunken',
                            ]"
                            @click="pick(row.entry.id, rank, row.rank)"
                        >
                            {{ rank }}
                            <span class="sr-only">
                                {{
                                    sharedWithOther(row.entry.id, rank)
                                        ? ', also chosen by another entry'
                                        : ''
                                }}
                            </span>
                        </button>
                    </div>
                </FormField>
            </LaneRow>
        </LaneList>
    </div>
</template>
