<script setup lang="ts">
import { Badge } from '@trackbase/ui';
import { LoaderCircle, Radio, RadioTower, WifiOff } from 'lucide-vue-next';
import { computed } from 'vue';
import type { LinkState } from '../../features/realtime/types';

const props = defineProps<{ state: LinkState }>();

const view = computed(() => {
    switch (props.state) {
        case 'connected':
            return {
                tone: 'success' as const,
                icon: Radio,
                text: 'Live',
                hint: 'You are told as soon as COA reopens a round.',
            };
        case 'connecting':
            return {
                tone: 'info' as const,
                icon: LoaderCircle,
                text: 'Connecting',
                hint: 'Connecting for live updates. Checking every 30 seconds meanwhile.',
            };
        case 'disconnected':
            return {
                tone: 'warning' as const,
                icon: WifiOff,
                text: 'Not live',
                hint: 'Live updates are down. Checking every 30 seconds instead.',
            };
        case 'unavailable':
            return {
                tone: 'neutral' as const,
                icon: RadioTower,
                text: 'Checking often',
                hint: 'Live updates are not set up. Checking every 30 seconds instead.',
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
