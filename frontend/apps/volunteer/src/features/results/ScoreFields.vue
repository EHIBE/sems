<script setup lang="ts">
import type { EventEntry } from '@trackbase/api-client';
import { FormField, Input } from '@trackbase/ui';
import { computed } from 'vue';
import type { EntryDraft } from './draft';
import { competingEntries } from './ranking';
import type { EntryErrors } from './validation';

const props = defineProps<{
    entries: readonly EventEntry[];
    drafts: readonly EntryDraft[];
    errors: Record<number, EntryErrors>;
}>();

const emit = defineEmits<{
    score: [entryId: number, text: string];
}>();

const rows = computed(() => {
    const competing = new Map(
        competingEntries(props.drafts).map((draft) => [draft.entryId, draft]),
    );

    return props.entries.flatMap((entry) => {
        const draft = competing.get(entry.id);

        return draft === undefined ? [] : [{ entry, draft }];
    });
});
</script>

<template>
    <div class="grid gap-4">
        <FormField
            v-for="row in rows"
            :key="row.entry.id"
            :label="`${row.entry.department_code} ${row.entry.team_name}`"
            :error="errors[row.entry.id]?.rawScore ?? null"
        >
            <Input
                :model-value="row.draft.rawScore"
                inputmode="decimal"
                autocomplete="off"
                placeholder="Optional"
                @update:model-value="emit('score', row.entry.id, $event)"
            />
        </FormField>
    </div>
</template>
