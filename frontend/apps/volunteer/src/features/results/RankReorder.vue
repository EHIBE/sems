<script setup lang="ts">
import type { EventEntry } from '@trackbase/api-client';
import {
    Button,
    Checkbox,
    DepartmentChip,
    RankPlate,
    SortableList,
} from '@trackbase/ui';
import { computed } from 'vue';
import type { EntryDraft } from './draft';
import { hasUnranked, sortedByRank, tiedWithAbove } from './ranking';
import type { EntryErrors } from './validation';

const props = defineProps<{
    entries: readonly EventEntry[];
    drafts: readonly EntryDraft[];
    errors: Record<number, EntryErrors>;
    serverErrors: Record<number, string[]>;
}>();

const emit = defineEmits<{
    order: [orderedIds: number[]];
    tie: [entryId: number, tied: boolean];
    useOrder: [];
}>();

interface Row {
    entry: EventEntry;
    draft: EntryDraft;
}

const rows = computed<Row[]>(() => {
    const byId = new Map(props.entries.map((entry) => [entry.id, entry]));
    const result: Row[] = [];

    for (const draft of sortedByRank(props.drafts)) {
        const entry = byId.get(draft.entryId);

        if (entry !== undefined) {
            result.push({ entry, draft });
        }
    }

    return result;
});
const tied = computed(() => tiedWithAbove(rows.value.map((row) => row.draft)));
const unranked = computed(() => hasUnranked(props.drafts));
const sharedRanks = computed(() => {
    const counts = new Map<number, number>();

    for (const row of rows.value) {
        if (row.draft.rank !== null) {
            counts.set(row.draft.rank, (counts.get(row.draft.rank) ?? 0) + 1);
        }
    }

    return new Set(
        [...counts.entries()]
            .filter(([, count]) => count > 1)
            .map(([rank]) => rank),
    );
});

function onOrder(next: Row[]): void {
    emit(
        'order',
        next.map((row) => row.entry.id),
    );
}

function messageOf(entryId: number): string | null {
    return (
        props.errors[entryId]?.rank ?? props.serverErrors[entryId]?.[0] ?? null
    );
}
</script>

<template>
    <div class="grid gap-3">
        <p class="text-fg-muted text-base">
            Drag the entries, or use the arrows, into the order they finished.
            Tick the box under an entry if it tied with the one above.
        </p>

        <Button v-if="unranked" variant="secondary" @click="emit('useOrder')">
            Rank in this order
        </Button>

        <SortableList
            :model-value="rows"
            :item-key="(row: Row) => row.entry.id"
            :item-label="
                (row: Row) =>
                    `${row.entry.department_code} ${row.entry.team_name}`
            "
            :show-rank="false"
            @update:model-value="onOrder"
        >
            <template #item="{ item, index }">
                <div class="grid gap-2" :data-entry="item.entry.id">
                    <div class="flex flex-wrap items-center gap-2">
                        <RankPlate
                            :rank="item.draft.rank ?? '-'"
                            :variant="
                                item.draft.rank !== null &&
                                sharedRanks.has(item.draft.rank)
                                    ? 'tie'
                                    : 'default'
                            "
                            :label="
                                item.draft.rank === null
                                    ? 'No rank yet'
                                    : undefined
                            "
                            :data-rank="item.draft.rank ?? 'none'"
                        />
                        <span v-if="item.draft.rank === null" class="sr-only"
                            >No rank yet</span
                        >
                        <DepartmentChip
                            :code="item.entry.department_code"
                            :name="item.entry.team_name"
                        />
                    </div>
                    <Checkbox
                        v-if="index > 0"
                        :model-value="tied.has(item.entry.id)"
                        label="Tied with the entry above"
                        @update:model-value="
                            emit('tie', item.entry.id, $event === true)
                        "
                    />
                    <p
                        v-if="messageOf(item.entry.id) !== null"
                        class="text-danger text-base font-semibold"
                        role="alert"
                    >
                        {{ messageOf(item.entry.id) }}
                    </p>
                </div>
            </template>
        </SortableList>
    </div>
</template>
