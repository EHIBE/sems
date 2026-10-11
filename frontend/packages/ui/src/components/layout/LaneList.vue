<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import { laneListClasses } from './lane';

interface Props {
    as?: 'ul' | 'ol';
    label?: string;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    as: 'ul',
    label: undefined,
    class: undefined,
});
</script>

<template>
    <component
        :is="as"
        role="list"
        :aria-label="label"
        :class="cn(laneListClasses, props.class)"
    >
        <slot />
    </component>
</template>
