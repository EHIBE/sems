<script setup lang="ts">
import type { EntryStatus, EventEntry } from '@trackbase/api-client';
import {
    DepartmentChip,
    FormField,
    LaneList,
    LaneRow,
    Select,
    type SelectOption,
} from '@trackbase/ui';
import { ENTRY_STATUS_LABELS, ENTRY_STATUSES, type EntryDraft } from './draft';

defineProps<{
    entries: readonly EventEntry[];
    drafts: readonly EntryDraft[];
}>();

const emit = defineEmits<{
    change: [entryId: number, status: EntryStatus];
}>();

const options: SelectOption[] = ENTRY_STATUSES.map((status) => ({
    value: status,
    label: ENTRY_STATUS_LABELS[status],
}));

function statusOf(drafts: readonly EntryDraft[], entryId: number): string {
    return (
        drafts.find((draft) => draft.entryId === entryId)?.status ?? 'competing'
    );
}

function update(entryId: number, value: string | undefined): void {
    const status = ENTRY_STATUSES.find((candidate) => candidate === value);

    if (status !== undefined) {
        emit('change', entryId, status);
    }
}
</script>

<template>
    <LaneList label="Status of each entry">
        <LaneRow
            v-for="entry in entries"
            :key="entry.id"
            :data-entry="entry.id"
            class="items-start"
        >
            <span class="grid gap-2 py-1">
                <DepartmentChip
                    :code="entry.department_code"
                    :name="entry.team_name"
                />
                <FormField
                    :label="`Status of ${entry.department_code} ${entry.team_name}`"
                    hide-label
                >
                    <Select
                        :model-value="statusOf(drafts, entry.id)"
                        :options="options"
                        @update:model-value="update(entry.id, $event)"
                    />
                </FormField>
            </span>
        </LaneRow>
    </LaneList>
</template>
