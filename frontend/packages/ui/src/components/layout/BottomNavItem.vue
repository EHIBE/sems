<script setup lang="ts">
import { Primitive } from 'reka-ui';
import type { Component, HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';

interface Props {
    label: string;
    icon: Component;
    active?: boolean;
    badge?: number | string;
    as?: string | Component;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    active: false,
    badge: undefined,
    as: 'a',
    class: undefined,
});
</script>

<template>
    <Primitive
        :as="as"
        :aria-current="active ? 'page' : undefined"
        :class="
            cn(
                'min-w-tap ease-sems md:rounded-control relative flex min-h-16 flex-1 touch-manipulation flex-col items-center justify-center gap-0.5 border-t-4 px-2 py-1 text-sm font-medium transition-colors duration-120 md:min-h-12 md:flex-none md:flex-row md:justify-start md:gap-3 md:border md:px-3 md:py-2 md:text-base [@media(max-height:30rem)]:min-h-12',
                active
                    ? 'border-app-accent bg-app-accent-soft text-app-accent-text font-bold'
                    : 'text-fg-muted hover:text-fg hover:bg-sunken border-transparent',
                props.class,
            )
        "
    >
        <span class="relative md:contents">
            <component :is="icon" aria-hidden="true" class="size-6" />
            <span
                v-if="badge !== undefined"
                class="bg-accent text-accent-fg absolute -top-1.5 -right-3 min-w-5 rounded-full px-1.5 text-center text-xs font-bold md:static md:order-last md:ml-auto"
                >{{ badge }}</span
            >
        </span>
        <span
            class="max-w-full truncate md:overflow-visible md:whitespace-normal"
            >{{ label }}</span
        >
    </Primitive>
</template>
