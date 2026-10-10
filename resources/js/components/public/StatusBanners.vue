<script setup lang="ts">
import { computed } from 'vue';
import type { PollStatus } from './useSnapshotPolling';

const props = defineProps<{
    online: boolean;
    status: PollStatus;
    updatedAt: string;
    hasSnapshot: boolean;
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
</script>

<template>
    <div class="flex flex-col gap-2" role="status" aria-live="polite">
        <p
            v-if="!online"
            class="pub-banner-offline rounded-lg px-4 py-3 text-sm font-medium"
        >
            {{ offlineText }}
        </p>
        <p
            v-else-if="status === 'error'"
            class="pub-banner-error rounded-lg px-4 py-2 text-sm"
        >
            {{ errorText }}
        </p>
    </div>
</template>
