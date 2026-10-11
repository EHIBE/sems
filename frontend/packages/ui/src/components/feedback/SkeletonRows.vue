<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import { laneListClasses } from '../layout/lane';

interface Props {
    rows?: number;
    plates?: boolean;
    label?: string;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    rows: 4,
    plates: true,
    label: 'Loading',
    class: undefined,
});
</script>

<template>
    <div
        role="status"
        aria-busy="true"
        :class="cn(laneListClasses, props.class)"
    >
        <span class="sr-only">{{ label }}</span>
        <div
            v-for="row in rows"
            :key="row"
            aria-hidden="true"
            class="flex min-h-16 items-center gap-3 px-4 py-3"
        >
            <div
                v-if="plates"
                class="bg-border-subtle size-11 shrink-0 animate-pulse rounded-sm motion-reduce:animate-none"
            />
            <div class="grid min-w-0 flex-1 gap-2">
                <div
                    class="bg-border-subtle rounded-control h-4 w-2/3 animate-pulse motion-reduce:animate-none"
                />
                <div
                    class="bg-border-subtle rounded-control h-3 w-1/3 animate-pulse motion-reduce:animate-none"
                />
            </div>
        </div>
    </div>
</template>
