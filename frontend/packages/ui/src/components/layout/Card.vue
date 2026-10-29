<script setup lang="ts">
import { computed } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';

interface Props {
    as?: 'div' | 'section' | 'article' | 'li';
    title?: string;
    titleLevel?: 2 | 3 | 4;
    description?: string;
    padded?: boolean;
    variant?: 'lane' | 'raised';
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    as: 'div',
    title: undefined,
    titleLevel: 3,
    description: undefined,
    padded: true,
    variant: 'lane',
    class: undefined,
});

const heading = computed(() => `h${props.titleLevel}`);
const hasHeader = computed(
    () => props.title !== undefined || props.description !== undefined,
);
</script>

<template>
    <component
        :is="as"
        :class="
            cn(
                'text-fg grid gap-3',
                variant === 'raised'
                    ? 'rounded-card border-border-subtle bg-surface-raised shadow-card border'
                    : 'border-lane border-y [[data-page-header]+&]:border-t-0',
                padded && (variant === 'raised' ? 'p-4' : 'px-1 py-4'),
                props.class,
            )
        "
    >
        <div v-if="hasHeader || $slots.actions" class="flex items-start gap-3">
            <div class="grid min-w-0 flex-1 gap-1">
                <component
                    :is="heading"
                    v-if="title !== undefined"
                    class="text-xl font-extrabold tracking-tight"
                >
                    {{ title }}
                </component>
                <p
                    v-if="description !== undefined"
                    class="text-fg-muted text-base"
                >
                    {{ description }}
                </p>
            </div>
            <div v-if="$slots.actions" class="flex shrink-0 items-center gap-2">
                <slot name="actions" />
            </div>
        </div>
        <div v-if="$slots.default"><slot /></div>
        <div
            v-if="$slots.footer"
            class="border-border-subtle flex flex-wrap items-center gap-2 border-t pt-3"
        >
            <slot name="footer" />
        </div>
    </component>
</template>
