<script setup lang="ts">
import { computed } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import { sanitizeHexColour } from '../../lib/colour';

interface Props {
    code: string;
    name?: string;
    colour?: string | null;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    name: undefined,
    colour: null,
    class: undefined,
});

const swatch = computed(() => sanitizeHexColour(props.colour));
</script>

<template>
    <span
        :class="
            cn(
                'border-border bg-surface-raised text-fg inline-flex max-w-full items-center gap-2 rounded-full border py-1 pr-3 pl-1.5 text-base',
                props.class,
            )
        "
    >
        <span
            aria-hidden="true"
            :class="
                cn(
                    'border-border size-5 shrink-0 rounded-full border-2',
                    swatch === null && 'bg-neutral-bg',
                )
            "
            v-bind="
                swatch === null ? {} : { style: { backgroundColor: swatch } }
            "
        />
        <span class="font-bold">{{ code }}</span>
        <span v-if="name !== undefined" class="truncate">{{ name }}</span>
    </span>
</template>
