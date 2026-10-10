<script setup lang="ts">
import { computed } from 'vue';
import type { HTMLAttributes } from 'vue';
import Badge from './Badge.vue';
import { syncDefinitions, syncLabel } from './sync';
import type { SyncState } from './sync';

interface Props {
    state: SyncState;
    pending?: number;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    pending: 0,
    class: undefined,
});

const definition = computed(() => syncDefinitions[props.state]);
const text = computed(() => syncLabel(props.state, props.pending));
</script>

<template>
    <span role="status" :data-state="state" class="inline-flex">
        <Badge
            :tone="definition.tone"
            :icon="definition.icon"
            :class="props.class"
        >
            {{ text }}
        </Badge>
    </span>
</template>
