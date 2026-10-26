<script setup lang="ts">
import { Inbox } from 'lucide-vue-next';
import type { Component, HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';

interface Props {
    title: string;
    description?: string;
    icon?: Component;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    description: undefined,
    icon: () => Inbox,
    class: undefined,
});
</script>

<template>
    <div
        :class="
            cn(
                'border-lane flex flex-col items-center gap-3 border-y border-dashed px-6 py-10 text-center [[data-page-header]+&]:border-t-0',
                props.class,
            )
        "
    >
        <component
            :is="icon"
            aria-hidden="true"
            class="text-fg-muted size-10"
        />
        <p class="text-fg text-xl font-extrabold tracking-tight break-words">
            {{ title }}
        </p>
        <p
            v-if="$slots.instruction"
            class="text-fg max-w-sm text-lg font-semibold"
        >
            <slot name="instruction" />
        </p>
        <p
            v-if="description !== undefined"
            class="text-fg-muted max-w-sm text-lg"
        >
            {{ description }}
        </p>
        <div
            v-if="$slots.default"
            class="mt-2 flex flex-wrap justify-center gap-2"
        >
            <slot />
        </div>
    </div>
</template>
