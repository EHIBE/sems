<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';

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
        :class="
            cn(
                'divide-border-subtle rounded-card border-border-subtle bg-surface-raised text-fg divide-y overflow-hidden border',
                props.class,
            )
        "
    >
        <slot />
    </component>
</template>
