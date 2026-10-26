<script setup lang="ts">
import { SyncPill } from '@sems/ui';
import { computed } from 'vue';
import { useRoundStore } from './useRoundStore';

const round = useRoundStore();

const waiting = computed(() => round.scoresQueue.waiting);
const anyScored = computed(
    () => round.progress?.entries.some((item) => item.scored > 0) ?? false,
);
</script>

<template>
    <p
        class="text-fg flex flex-wrap items-center gap-x-2 gap-y-1 text-base"
        data-testid="save-state"
    >
        <template v-if="waiting > 0">
            <SyncPill state="queued" label="Saved on this device" />
            <span>Waiting to be sent.</span>
        </template>
        <template v-else-if="anyScored">
            <SyncPill state="synced" label="Sent" />
            <span>Your scores are saved.</span>
        </template>
        <span v-else>Your scores are saved.</span>
    </p>
</template>
