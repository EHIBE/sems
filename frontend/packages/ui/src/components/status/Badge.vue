<script setup lang="ts">
import { computed } from 'vue';
import type { Component, HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import type { Tone } from '../../lib/tone';
import { badgeVariants } from './badge.variants';
import type { BadgeSize } from './badge.variants';

interface Props {
    tone?: Tone;
    size?: BadgeSize;
    icon?: Component;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    tone: 'neutral',
    size: 'md',
    icon: undefined,
    class: undefined,
});

const classes = computed(() =>
    cn(badgeVariants({ tone: props.tone, size: props.size }), props.class),
);
const iconClass = computed(() => (props.size === 'lg' ? 'size-5' : 'size-4'));
</script>

<template>
    <span :class="classes">
        <component
            :is="icon"
            v-if="icon !== undefined"
            aria-hidden="true"
            :class="cn('shrink-0', iconClass)"
        />
        <slot />
    </span>
</template>
