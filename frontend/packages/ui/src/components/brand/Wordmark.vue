<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';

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
                'text-fg inline-flex items-center gap-2 leading-none',
                sizes[size],
                props.class,
            )
        "
    >
        <svg
            aria-hidden="true"
            viewBox="0 0 24 24"
            fill="currentColor"
            class="text-app-accent-text size-[1.2em] shrink-0"
        >
            <rect x="2" y="4" width="20" height="4" />
            <rect x="2" y="10" width="15" height="4" />
            <rect x="2" y="16" width="10" height="4" />
        </svg>
        <span class="font-extrabold tracking-tight">TrackBase</span>
        <span
            v-if="label !== undefined"
            class="border-lane text-fg-muted border-l-2 pl-2 text-sm font-semibold tracking-wide uppercase"
            >{{ label }}</span
        >
    </span>
</template>
