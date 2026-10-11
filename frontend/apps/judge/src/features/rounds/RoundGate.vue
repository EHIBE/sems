<script setup lang="ts">
import { ErrorState, SkeletonRows } from '@trackbase/ui';
import { computed, onMounted, watch } from 'vue';
import { useRoundStore } from './useRoundStore';

const props = defineProps<{ roundId: number }>();

const round = useRoundStore();

const ready = computed(
    () =>
        round.roundId === props.roundId &&
        round.status === 'ready' &&
        round.round !== null,
);

function open(): void {
    void round.ensure(props.roundId);
}

function retry(): void {
    void round.load(props.roundId);
}

onMounted(open);
watch(() => props.roundId, open);
</script>

<template>
    <div v-if="ready"><slot /></div>
    <ErrorState
        v-else-if="round.status === 'error'"
        title="This round did not load"
        :description="round.message ?? undefined"
        action-label="Try again"
        @action="retry"
    />
    <SkeletonRows
        v-else
        :rows="4"
        label="Loading the round"
        data-testid="round-loading"
    />
</template>
