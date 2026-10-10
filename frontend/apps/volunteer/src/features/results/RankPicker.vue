<script setup lang="ts">
import type { EventEntry } from '@trackbase/api-client';
import {
    DepartmentChip,
    FormField,
    Select,
    type SelectOption,
} from '@trackbase/ui';
import { computed } from 'vue';
import { ordinal } from '../../shared/format';
import type { EntryDraft } from './draft';
import { competingEntries, rankOptions } from './ranking';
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

const options = computed<SelectOption[]>(() =>
    rankOptions(props.drafts.length).map((rank) => ({
        value: String(rank),
        label: ordinal(rank),
    })),
);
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

function update(entryId: number, value: string | undefined): void {
    emit('rank', entryId, value === undefined ? null : Number(value));
}

function messageOf(entryId: number): string | null {
    return (
        props.errors[entryId]?.rank ?? props.serverErrors[entryId]?.[0] ?? null
    );
}
</script>

<template>
    <ul class="grid gap-4" aria-label="Pick a rank for each entry">
        <li
            v-for="row in rows"
            :key="row.entry.id"
            class="grid gap-2"
            :data-entry="row.entry.id"
        >
            <DepartmentChip
                :code="row.entry.department_code"
                :name="row.entry.team_name"
            />
            <FormField
                :label="`Rank for ${row.entry.department_code} ${row.entry.team_name}`"
                hide-label
                :error="messageOf(row.entry.id)"
            >
                <Select
                    :model-value="
                        row.rank === null ? undefined : String(row.rank)
                    "
                    :options="options"
                    placeholder="Pick a rank"
                    @update:model-value="update(row.entry.id, $event)"
                />
            </FormField>
        </li>
    </ul>
</template>
