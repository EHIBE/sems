<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import { SEMS_WORDMARK } from './artwork';

type WordmarkSize = 'sm' | 'md' | 'lg';

interface Props {
    label?: string;
    size?: WordmarkSize;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    label: undefined,
    size: 'md',
    class: undefined,
});

const sizes: Record<WordmarkSize, string> = {
    sm: 'text-base',
    md: 'text-xl',
    lg: 'text-3xl',
};
</script>

<template>
    <span
        :class="
            cn(
                'text-fg inline-flex items-center gap-2.5 leading-none',
                sizes[size],
                props.class,
            )
        "
    >
        <svg
            role="img"
            aria-label="SEMS"
            :viewBox="SEMS_WORDMARK.viewBox"
            class="h-[0.9em] w-auto shrink-0"
        >
            <path fill="currentColor" :d="SEMS_WORDMARK.body" />
            <path class="fill-lead" :d="SEMS_WORDMARK.lead" />
        </svg>
        <span
            v-if="label !== undefined"
            class="border-lane text-fg-muted border-l pl-2.5 text-[0.8em] font-semibold"
            >{{ label }}</span
        >
    </span>
</template>
