<script setup lang="ts">
import { computed } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';

type NumeralSize = 'md' | 'lg' | 'xl';
type NumeralTone = 'default' | 'muted' | 'accent';

interface Props {
    value: number | string;
    size?: NumeralSize;
    unit?: string;
    tone?: NumeralTone;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    size: 'md',
    unit: undefined,
    tone: 'default',
    class: undefined,
});

const sizes: Record<NumeralSize, string> = {
    md: 'text-score-md',
    lg: 'text-score-lg',
    xl: 'text-score-xl',
};
const tones: Record<NumeralTone, string> = {
    default: 'text-fg',
    muted: 'text-fg-muted',
    accent: 'text-app-accent-text',
};
const classes = computed(() =>
    cn(
        'inline-flex items-baseline gap-1 font-extrabold tracking-tight tabular-nums',
        sizes[props.size],
        tones[props.tone],
        props.class,
    ),
);
</script>

<template>
    <span :class="classes" :data-size="size">
        <span>{{ value }}</span>
        <span
            v-if="unit !== undefined"
            class="text-fg-muted text-base font-semibold tracking-normal"
            >{{ unit }}</span
        >
    </span>
</template>
