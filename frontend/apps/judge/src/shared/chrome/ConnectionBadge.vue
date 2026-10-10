<script setup lang="ts">
import { LoaderCircle, Radio, RadioTower, WifiOff } from 'lucide-vue-next';
import { computed } from 'vue';
import type { LinkState } from '../../features/realtime/types';

const props = defineProps<{ state: LinkState }>();

const view = computed(() => {
    switch (props.state) {
        case 'connected':
            return {
                icon: Radio,
                tone: 'text-success-ink',
                text: 'Live',
                hint: 'You are told as soon as COA reopens a round.',
            };
        case 'connecting':
            return {
                icon: LoaderCircle,
                tone: 'text-info-ink',
                text: 'Connecting',
                hint: 'Connecting for live updates. Checking every 30 seconds meanwhile.',
            };
        case 'disconnected':
            return {
                icon: WifiOff,
                tone: 'text-warning-ink',
                text: 'Not live',
                hint: 'Live updates are down. Checking every 30 seconds instead.',
            };
        case 'unavailable':
            return {
                icon: RadioTower,
                tone: 'text-fg-muted',
                text: 'Checking often',
                hint: 'Live updates are not set up. Checking every 30 seconds instead.',
            };
    }
});
</script>

<template>
    <span
        :title="view.hint"
        :data-link="state"
        class="text-fg-muted inline-flex items-center gap-1.5 text-base font-semibold"
    >
        <component
            :is="view.icon"
            aria-hidden="true"
            :class="[
                'size-4 shrink-0',
                view.tone,
                state === 'connecting' &&
                    'animate-spin motion-reduce:animate-none',
            ]"
        />
        <span>{{ view.text }}</span>
        <span class="sr-only">. {{ view.hint }}</span>
    </span>
</template>
