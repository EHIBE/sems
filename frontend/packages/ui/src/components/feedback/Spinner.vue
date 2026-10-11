<script setup lang="ts">
import { LoaderCircle } from 'lucide-vue-next';
import { computed } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';

interface Props {
    size?: 'sm' | 'md' | 'lg';
    label?: string;
    decorative?: boolean;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    size: 'md',
    label: 'Loading',
    decorative: false,
    class: undefined,
});

const sizeClass = computed(() => {
    switch (props.size) {
        case 'sm':
            return 'size-4';
        case 'lg':
            return 'size-8';
        case 'md':
            return 'size-6';
    }
});
</script>

<template>
    <span
        :role="decorative ? undefined : 'status'"
        :aria-hidden="decorative ? 'true' : undefined"
        :class="cn('inline-flex items-center justify-center', props.class)"
    >
        <LoaderCircle
            aria-hidden="true"
            :class="cn('animate-spin motion-reduce:animate-none', sizeClass)"
        />
        <span v-if="!decorative" class="sr-only">{{ label }}</span>
    </span>
</template>
