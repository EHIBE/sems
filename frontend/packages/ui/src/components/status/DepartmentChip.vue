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
const pins = [
    'top-0.5 left-0.5',
    'top-0.5 right-0.5',
    'bottom-0.5 left-0.5',
    'right-0.5 bottom-0.5',
];
</script>

<template>
    <span
        :class="
            cn(
                'text-fg inline-flex max-w-full items-center gap-2 text-base',
                props.class,
            )
        "
    >
        <span
            class="border-border bg-bib text-bib-ink relative inline-flex min-h-8 shrink-0 items-center gap-1.5 rounded-sm border px-2.5 py-1 leading-none font-extrabold tabular-nums"
            data-bib
        >
            <span
                v-for="pin in pins"
                :key="pin"
                aria-hidden="true"
                :class="cn('bg-lane absolute size-1 rounded-full', pin)"
            />
            <span
                aria-hidden="true"
                :class="
                    cn(
                        'border-border size-3.5 shrink-0 rounded-full border-2',
                        swatch === null && 'bg-neutral-bg',
                    )
                "
                v-bind="
                    swatch === null
                        ? {}
                        : { style: { backgroundColor: swatch } }
                "
            />
            <span>{{ code }}</span>
        </span>
        <span v-if="name !== undefined" class="min-w-0 truncate">{{
            name
        }}</span>
    </span>
</template>
