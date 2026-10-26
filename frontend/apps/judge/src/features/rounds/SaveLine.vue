<script setup lang="ts">
import { computed } from 'vue';
import { useSyncStore } from '../outbox/useSyncStore';
import { useRoundStore } from './useRoundStore';

const round = useRoundStore();
const sync = useSyncStore();

const waiting = computed(() => round.scoresQueue.waiting);
const failing = computed(
    () =>
        sync.syncState === 'paused' ||
        sync.rows.some((row) => row.state === 'failed'),
);
</script>

<template>
    <p v-if="!failing" class="text-fg text-base" data-testid="save-state">
        {{
            waiting > 0
                ? 'Saved on this device, waiting to be sent.'
                : 'Your scores are saved.'
        }}
    </p>
</template>
