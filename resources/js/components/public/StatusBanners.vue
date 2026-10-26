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
    <div role="status" aria-live="polite" class="pub-banners">
        <p v-if="!online" class="pub-banner" data-tone="offline">
            <svg
                width="20"
                height="20"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                aria-hidden="true"
            >
                <path
                    d="M2 9a16 16 0 0 1 20 0M5 12.5a11 11 0 0 1 14 0M8.5 16a6 6 0 0 1 7 0M12 20h.01M3 3l18 18"
                />
            </svg>
            <span>{{ offlineText }}</span>
        </p>
        <p v-else-if="status === 'error'" class="pub-banner" data-tone="error">
            <svg
                width="20"
                height="20"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                aria-hidden="true"
            >
                <circle cx="12" cy="12" r="9" />
                <path d="M12 7.5v5.5M12 16.5h.01" />
            </svg>
            <span>{{ errorText }}</span>
        </p>
        <p v-else-if="showStale" class="pub-banner" data-tone="stale">
            <svg
                width="20"
                height="20"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                aria-hidden="true"
            >
                <circle cx="12" cy="12" r="9" />
                <path d="M12 7v5l3 2" />
            </svg>
            <span
                >Not refreshed for {{ staleMinutes }} min. These numbers may be
                behind.</span
            >
        </p>
    </div>
</template>
