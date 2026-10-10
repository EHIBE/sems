<script setup lang="ts">
import { Alert, Button, Card, Skeleton } from '@trackbase/ui';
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
    <Alert v-else-if="round.status === 'error'" tone="danger">
        {{ round.message }}
        <template #action>
            <Button variant="secondary" @click="retry">Try again</Button>
        </template>
    </Alert>
    <Card v-else aria-busy="true" data-testid="round-loading">
        <Skeleton :lines="4" />
    </Card>
</template>
