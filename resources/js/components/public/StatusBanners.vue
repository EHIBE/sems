<script setup lang="ts">
import { computed } from 'vue';
import type { PollStatus } from './useSnapshotPolling';

const props = defineProps<{
    online: boolean;
    status: PollStatus;
    updatedAt: string;
    hasSnapshot: boolean;
    staleMinutes?: number | null;
}>();

const offlineText = computed(() =>
    props.hasSnapshot
        ? `You are offline. Showing last update ${props.updatedAt}`
        : 'You are offline.',
);
const errorText = computed(() =>
    props.hasSnapshot
        ? `Could not refresh the standings. Showing the last update at ${props.updatedAt}. Trying again shortly.`
        : 'Could not load the standings. Trying again shortly.',
);
const showStale = computed(
    () =>
        props.hasSnapshot &&
        props.online &&
        props.status !== 'error' &&
        props.staleMinutes !== null &&
        props.staleMinutes !== undefined,
);
</script>

<template>
    <div role="status" aria-live="polite">
        <p v-if="!online" class="pub-banner pub-banner-offline">
            {{ offlineText }}
        </p>
        <p v-else-if="status === 'error'" class="pub-banner pub-banner-error">
            {{ errorText }}
        </p>
        <p v-else-if="showStale" class="pub-banner pub-banner-stale">
            Not refreshed for {{ staleMinutes }} min. These numbers may be
            behind.
        </p>
    </div>
</template>
