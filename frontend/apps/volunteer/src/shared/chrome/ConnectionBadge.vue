<script setup lang="ts">
import { tabulator } from '../branding';
import { computed } from 'vue';
import type { LinkState } from '../../features/realtime/link';

const props = defineProps<{ state: LinkState }>();

const view = computed(() => {
    switch (props.state) {
        case 'connected':
            return {
                text: 'Live',
                hint: `Results update as soon as ${tabulator()} acts.`,
            };
        case 'connecting':
            return {
                text: 'Connecting',
                hint: 'Connecting for live updates. Checking every minute meanwhile.',
            };
        case 'disconnected':
            return {
                text: 'Not live',
                hint: 'Live updates are down. Checking every minute instead.',
            };
        case 'unavailable':
            return {
                text: 'Checking often',
                hint: 'Live updates are not set up. Checking every minute instead.',
            };
    }
});
</script>

<template>
    <span :title="view.hint" :data-link="state" data-testid="connection"
        >{{ view.text }}<span class="sr-only">: {{ view.hint }}</span></span
    >
</template>
