<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';

interface Props {
    lines?: number;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    lines: 1,
    class: undefined,
});
</script>

<template>
    <div v-if="lines > 1" aria-hidden="true" class="grid gap-2">
        <div
            v-for="line in lines"
            :key="line"
            :class="
                cn(
                    'rounded-control bg-border-subtle h-4 animate-pulse motion-reduce:animate-none',
                    line === lines && 'w-2/3',
                    props.class,
                )
            "
        />
    </div>
    <div
        v-else
        aria-hidden="true"
        :class="
            cn(
                'rounded-control bg-border-subtle h-4 animate-pulse motion-reduce:animate-none',
                props.class,
            )
        "
    />
</template>
