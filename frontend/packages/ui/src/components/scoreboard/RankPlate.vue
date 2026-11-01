<script setup lang="ts">
import { computed } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';

type PlateVariant = 'default' | 'leader' | 'tie' | 'next' | 'open';
type PlateSize = 'md' | 'lg';

interface Props {
    rank: number | string;
    variant?: PlateVariant;
    size?: PlateSize;
    label?: string;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    variant: 'default',
    size: 'md',
    label: undefined,
    class: undefined,
});

const variants: Record<PlateVariant, string> = {
    default: 'bg-plate text-plate-ink border-plate',
    leader: 'bg-app-accent text-app-accent-ink border-app-accent-edge',
    tie: 'bg-transparent text-fg border-plate',
    next: 'bg-lead text-lead-ink border-accent-ink',
    open: 'bg-transparent text-fg-muted border-border',
};
const sizes: Record<PlateSize, string> = {
    md: 'min-h-tap min-w-tap text-xl',
    lg: 'min-h-14 min-w-14 text-score-md',
};
const accessibleLabel = computed(() => {
    if (props.label !== undefined) {
        return props.label;
    }

    return props.variant === 'tie'
        ? `Tied for rank ${props.rank}`
        : `Rank ${props.rank}`;
});
const shown = computed(() =>
    props.variant === 'tie' ? `T${props.rank}` : String(props.rank),
);
</script>

<template>
    <span
        role="img"
        :aria-label="accessibleLabel"
        :data-variant="variant"
        :class="
            cn(
                'relative inline-flex shrink-0 items-center justify-center rounded-sm border-2 px-2 leading-none font-extrabold tabular-nums',
                variants[variant],
                sizes[size],
                props.class,
            )
        "
    >
        <span aria-hidden="true">{{ shown }}</span>
        <span
            v-if="variant === 'next'"
            aria-hidden="true"
            class="border-accent-ink motion-safe:animate-ring absolute -inset-0.5 rounded-sm border-2 motion-reduce:hidden"
        ></span>
    </span>
</template>
