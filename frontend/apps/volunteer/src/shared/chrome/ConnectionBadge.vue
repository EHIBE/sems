<script setup lang="ts">
import { Badge } from '@trackbase/ui';
import { LoaderCircle, Radio, RadioTower, WifiOff } from 'lucide-vue-next';
import { computed } from 'vue';
import type { LinkState } from '../../features/realtime/link';

const props = defineProps<{ state: LinkState }>();

const view = computed(() => {
    switch (props.state) {
        case 'connected':
            return {
                tone: 'success' as const,
                icon: Radio,
                text: 'Live',
                hint: 'Results update as soon as COA acts.',
            };
        case 'connecting':
            return {
                tone: 'info' as const,
                icon: LoaderCircle,
                text: 'Connecting',
                hint: 'Connecting for live updates. Checking every minute meanwhile.',
            };
        case 'disconnected':
            return {
                tone: 'warning' as const,
                icon: WifiOff,
                text: 'Not live',
                hint: 'Live updates are down. Checking every minute instead.',
            };
        case 'unavailable':
            return {
                tone: 'neutral' as const,
                icon: RadioTower,
                text: 'Checking often',
                hint: 'Live updates are not set up. Checking every minute instead.',
            };
    }
});
</script>

<template>
    <span :title="view.hint" :data-link="state" class="inline-flex">
        <Badge :tone="view.tone" :icon="view.icon" size="sm">
            {{ view.text }}
            <span class="sr-only">. {{ view.hint }}</span>
        </Badge>
    </span>
</template>
