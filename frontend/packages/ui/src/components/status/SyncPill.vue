<script setup lang="ts">
import { computed } from 'vue';
import type { Component, HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import { badgeVariants } from './badge.variants';
import { syncPillDefinitions, syncPillLabel } from './syncPill';
import type { SyncPillState } from './syncPill';

interface Props {
    state: SyncPillState;
    count?: number;
    label?: string;
    icon?: Component;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    count: 0,
    label: undefined,
    icon: undefined,
    class: undefined,
});

const definition = computed(() => syncPillDefinitions[props.state]);
const iconComponent = computed(() => props.icon ?? definition.value.icon);
const text = computed(
    () => props.label ?? syncPillLabel(props.state, props.count),
);
</script>

<template>
    <span
        role="status"
        :data-state="state"
        :class="
            cn(
                badgeVariants({ tone: definition.tone, size: 'md' }),
                'min-h-8 min-w-0 font-bold whitespace-nowrap',
                props.class,
            )
        "
    >
        <component
            :is="iconComponent"
            aria-hidden="true"
            :class="
                cn(
                    'size-4 shrink-0',
                    state === 'sending' &&
                        'animate-spin motion-reduce:animate-none',
                )
            "
        />
        <span class="min-w-0 truncate">{{ text }}</span>
    </span>
</template>
